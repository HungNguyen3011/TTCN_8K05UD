<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const COLUMNS = [
        'baocaovipham.MABAOCAO', 'baocaovipham.MABINHLUAN', 'baocaovipham.MACONGTHUC',
        'binhluan.MABINHLUAN', 'binhluan.MACONGTHUC',
        'congthuc.MACONGTHUC', 'congthuc.MAPHIENBANCONGKHAI',
        'congvieckiemduyet.MABAOCAO', 'congvieckiemduyet.MACONGVIEC', 'congvieckiemduyet.MAKHANGNGHI', 'congvieckiemduyet.MAPHIENBAN',
        'danhgia.MACONGTHUC', 'danhgia.MADANHGIA', 'danhmuc.MADANHMUC', 'datlaimatkhau.MADATLAI',
        'khangnghi.MAKHANGNGHI', 'khangnghi.MAQUYETDINH_GOC',
        'lichsu_congviec.MACONGVIEC', 'lichsu_congviec.MALICHSU',
        'nguoidung_vaitro.MAVAITRO', 'nguyenlieu.MANGUYENLIEU', 'otp_email.MAOTP', 'otp_email.SOLANSAI',
        'phanhoikhangnghi.MAKHANGNGHI', 'phanhoikhangnghi.MAPHANHOI',
        'phienban_buoc.MAPHIENBAN', 'phienban_buoc.MAPHIENBANBUOC', 'phienban_buoc.THUTU',
        'phienban_congthuc.MACONGTHUC', 'phienban_congthuc.MADANHMUC', 'phienban_congthuc.MAPHIENBAN',
        'phienban_congthuc.SOVERSION', 'phienban_congthuc.THOIGIANAU',
        'phienban_nguyenlieu.MANGUYENLIEU', 'phienban_nguyenlieu.MAPHIENBAN',
        'phienban_nguyenlieu.MAPHIENBANNGUYENLIEU', 'phienban_nguyenlieu.THUTU',
        'quyetdinhkiemduyet.MACONGVIEC', 'quyetdinhkiemduyet.MAQUYETDINH', 'thongbao.MATHONGBAO',
        'vaitro.MAVAITRO', 'xemxetkhangnghi.MAKHANGNGHI', 'xemxetkhangnghi.MAXEMXET',
        'yeucautracongviec.MACONGVIEC', 'yeucautracongviec.MAYEUCAU',
        'yeuthich.MACONGTHUC', 'yeuthich.MAYEUTHICH',
    ];

    public function up(): void
    {
        $this->convertIntegerTypes('int unsigned', 'int');
    }

    public function down(): void
    {
        $this->convertIntegerTypes('int', 'int unsigned');
    }

    private function convertIntegerTypes(string $from, string $to): void
    {
        $targets = [];
        $tableNames = [];
        foreach (self::COLUMNS as $reference) {
            [$table, $column] = explode('.', $reference, 2);
            $targets[strtolower($table.'.'.$column)] = true;
            $tableNames[$table] = $table;
        }
        $tableNames = array_values($tableNames);
        $placeholders = implode(',', array_fill(0, count($tableNames), '?'));
        $columns = DB::select(
            "SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($placeholders)",
            $tableNames
        );
        $columnMap = [];
        foreach ($columns as $column) {
            $key = strtolower($column->TABLE_NAME.'.'.$column->COLUMN_NAME);
            if (isset($targets[$key])) {
                $columnMap[$key] = $column;
            }
        }
        foreach ($targets as $key => $_) {
            if (! isset($columnMap[$key])) {
                throw new RuntimeException("Expected schema column is missing: {$key}");
            }
            $actualType = strtolower($columnMap[$key]->COLUMN_TYPE);
            if ($actualType !== $from && $actualType !== $to) {
                throw new RuntimeException("Unexpected schema type for {$key}: {$actualType}");
            }
        }

        $foreignKeyRows = DB::select(
            "SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, k.ORDINAL_POSITION, r.UPDATE_RULE, r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.TABLE_NAME = k.TABLE_NAME AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.TABLE_NAME IN ($placeholders) AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION",
            $tableNames
        );
        $foreignKeys = [];
        foreach ($foreignKeyRows as $row) {
            $key = strtolower($row->TABLE_NAME.'.'.$row->CONSTRAINT_NAME);
            if (! isset($foreignKeys[$key])) {
                $foreignKeys[$key] = [
                    'table' => $row->TABLE_NAME,
                    'name' => $row->CONSTRAINT_NAME,
                    'columns' => [],
                    'referenced_table' => $row->REFERENCED_TABLE_NAME,
                    'referenced_columns' => [],
                    'update' => $row->UPDATE_RULE,
                    'delete' => $row->DELETE_RULE,
                    'affected' => false,
                ];
            }
            $foreignKeys[$key]['columns'][] = $row->COLUMN_NAME;
            $foreignKeys[$key]['referenced_columns'][] = $row->REFERENCED_COLUMN_NAME;
            $local = strtolower($row->TABLE_NAME.'.'.$row->COLUMN_NAME);
            $parent = strtolower($row->REFERENCED_TABLE_NAME.'.'.$row->REFERENCED_COLUMN_NAME);
            if (isset($targets[$local]) || isset($targets[$parent])) {
                $foreignKeys[$key]['affected'] = true;
            }
        }

        foreach ($foreignKeys as $foreignKey) {
            if ($foreignKey['affected']) {
                DB::statement('ALTER TABLE '.$this->quote($foreignKey['table']).' DROP FOREIGN KEY '.$this->quote($foreignKey['name']));
            }
        }

        foreach ($columnMap as $key => $column) {
            if (strtolower($column->COLUMN_TYPE) === $to) {
                continue;
            }
            $definition = strtoupper($to === 'int unsigned' ? 'INT UNSIGNED' : 'INT');
            $definition .= $column->IS_NULLABLE === 'YES' ? ' NULL' : ' NOT NULL';
            if ($column->COLUMN_DEFAULT !== null) {
                $default = (string) $column->COLUMN_DEFAULT;
                $definition .= is_numeric($default)
                    ? ' DEFAULT '.$default
                    : " DEFAULT '".str_replace("'", "''", $default)."'";
            }
            if (str_contains(strtolower($column->EXTRA), 'auto_increment')) {
                $definition .= ' AUTO_INCREMENT';
            }
            if ($column->COLUMN_COMMENT !== '') {
                $definition .= " COMMENT '".str_replace("'", "''", $column->COLUMN_COMMENT)."'";
            }
            DB::statement('ALTER TABLE '.$this->quote($column->TABLE_NAME).' MODIFY COLUMN '.$this->quote($column->COLUMN_NAME).' '.$definition);
        }

        foreach ($foreignKeys as $foreignKey) {
            if (! $foreignKey['affected']) {
                continue;
            }
            $allowedRules = ['CASCADE', 'RESTRICT', 'SET NULL', 'NO ACTION'];
            $update = strtoupper($foreignKey['update']);
            $delete = strtoupper($foreignKey['delete']);
            if (! in_array($update, $allowedRules, true) || ! in_array($delete, $allowedRules, true)) {
                throw new RuntimeException('Unsupported referential action in '.$foreignKey['name']);
            }
            $localColumns = implode(', ', array_map(fn (string $name): string => $this->quote($name), $foreignKey['columns']));
            $referencedColumns = implode(', ', array_map(fn (string $name): string => $this->quote($name), $foreignKey['referenced_columns']));
            DB::statement(
                'ALTER TABLE '.$this->quote($foreignKey['table']).' ADD CONSTRAINT '.$this->quote($foreignKey['name'])
                .' FOREIGN KEY ('.$localColumns.') REFERENCES '.$this->quote($foreignKey['referenced_table'])
                .' ('.$referencedColumns.') ON UPDATE '.$update.' ON DELETE '.$delete
            );
        }
    }

    private function quote(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
};
