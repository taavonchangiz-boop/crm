<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Entities\Setting;

class BackupController extends Controller
{
    public function index()
    {
        $tables = DB::select('SHOW TABLES');
        $tableNames = array_map(fn($r) => array_values((array)$r)[0], $tables);
        return view('app.backups', compact('tableNames'));
    }

    public function database()
    {
        $db = DB::getDatabaseName();
        $filename = 'moshtariyar-db-backup-' . now()->format('Ymd-His') . '.sql';

        return response()->streamDownload(function () use ($db) {
            echo "-- MoshtariYar CRM Database Backup\n";
            echo "-- Database: {$db}\n";
            echo "-- Generated at: " . now()->toDateTimeString() . "\n\n";
            echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

            $tables = DB::select('SHOW TABLES');
            foreach ($tables as $row) {
                $table = array_values((array)$row)[0];
                $create = DB::select("SHOW CREATE TABLE `{$table}`");
                $createSql = array_values((array)$create[0])[1] ?? '';
                echo "DROP TABLE IF EXISTS `{$table}`;\n";
                echo $createSql . ";\n\n";

                DB::table($table)->orderByRaw('1')->chunk(500, function ($rows) use ($table) {
                    foreach ($rows as $r) {
                        $data = (array) $r;
                        $cols = array_map(fn($c) => '`' . str_replace('`','``',$c) . '`', array_keys($data));
                        $vals = array_map(function ($v) {
                            if ($v === null) return 'NULL';
                            return DB::getPdo()->quote((string) $v);
                        }, array_values($data));
                        echo "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
                    }
                });
                echo "\n";
            }
            echo "SET FOREIGN_KEY_CHECKS=1;\n";
        }, $filename, ['Content-Type' => 'application/sql; charset=UTF-8']);
    }

    public function settings()
    {
        $rows = Schema::hasTable('settings') ? Setting::where('is_secret', false)->get(['group','key','value']) : collect();
        return response()->json([
            'app' => 'مشتری‌یار',
            'exported_at' => now()->toIso8601String(),
            'settings' => $rows,
        ], 200, [
            'Content-Disposition' => 'attachment; filename="moshtariyar-settings-' . now()->format('Ymd-His') . '.json"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
