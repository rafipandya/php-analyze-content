<?php
namespace Php\AnalyzeContent;

use League\Csv\Writer;

class CsvExporter {
    public static function save(string $filename, array $data): void {
        if (empty($data)) return;

        $dir = dirname($filename);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $csv = Writer::from($filename, 'w+');

        $header = [
            'Judul',
            'Tanggal',
            'Isi (preview)',
            'Jumlah Kata',
            'Panjang Rata-rata Kalimat',
            'Keyword AI/Teknologi',
            'Source'
        ];
        $csv->insertOne($header);

        // Isi baris CSV
        foreach ($data as $row) {
            $csv->insertOne([
                $row['title'] ?? '',
                function_exists('dateFormat') ? dateFormat($row['date'] ?? '') : ($row['date'] ?? ''),
                mb_substr($row['content'] ?? '', 0, 300),
                $row['word_count'] ?? 0,
                round($row['avg_sentence_length'] ?? 0, 2),
                $row['keyword_count'] ?? 0,
                $row['source'] ?? '',
            ]);
        }
    }
}