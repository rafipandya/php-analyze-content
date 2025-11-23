<?php
// sembunyikan deprecated warnings (opsi sementara)
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

require_once __DIR__ . '/../vendor/autoload.php';

use Php\AnalyzeContent\Scraper;
use Php\AnalyzeContent\Analyzer;
use Php\AnalyzeContent\CsvExporter;

function dateFormat(?string $dateStr): string {
    if (!$dateStr) return '';

    try {
        $dt = new DateTime($dateStr);

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $day   = $dt->format('j');
        $month = $months[(int)$dt->format('n')];
        $year  = $dt->format('Y');

        $formatted = "$day $month $year";

        if ($dt->format('H:i') !== '00:00') {
            $formatted .= " " . $dt->format('H:i');
        }

        return $formatted;

    } catch (Exception $e) {
        return $dateStr;
    }
}

$data = [];
$logLines = [];

if (isset($_POST['scrape'])) {
    $scraper = new Scraper();
    $links = $scraper->getArticleLinks('https://www.liputan6.com/tekno', 5);
    $logLines[] = "Found links: " . count($links);

    foreach ($links as $link) {
        $article = $scraper->scrapeArticle($link);

        if (empty(trim($article['content']))) {
            $logLines[] = "EMPTY CONTENT for: " . $link;
        }

        $article['word_count'] = Analyzer::wordCount($article['content']);
        $article['avg_sentence_length'] = Analyzer::avgSentenceLength($article['content']);
        $article['keyword_count'] = Analyzer::keywordCount($article['content'], ['AI', 'teknologi']);

        $logLines[] = sprintf("Article: %s | words=%d | avgSent=%.2f | keywords=%d",
            mb_substr($article['title'] ?? '(no-title)', 0, 60),
            $article['word_count'],
            $article['avg_sentence_length'],
            $article['keyword_count']
        );

        $data[] = $article;
    }

    // CSV file
    CsvExporter::save(__DIR__ . '/news-scraper.csv', $data);

    // Debugging purpose
    file_put_contents(__DIR__ . '/scrape.log', implode("\n", $logLines) . "\n", FILE_APPEND);
}
?>

<!-- Content -->
<!DOCTYPE html>
<html>

<style>
    #loadingOverlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(2px);
        z-index: 9999;
        justify-content: center;
        align-items: center;
        font-size: 1.5rem;
        font-weight: bold;
    }

    .btn-scraper {
        background: #6710FF !important;
        color: white !important;
    }

    table th {
        vertical-align: middle;
    }

    #article-table {
        table-layout: fixed;
        width: 100%;
    }

    #article-table th,
    #article-table td {
        width: calc(100% / 7);
        text-align: center;
        vertical-align: middle;
        word-wrap: break-word;
    }
</style>

<script>
    function showLoading() {
        document.getElementById('loadingOverlay').style.display = 'flex';
    }
</script>

<head>
    <title>PHP News Analyzer</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
    <h1>PHP News Analyzer</h1>
    <form method="post">
        <button class="btn btn-scraper" name="scrape" onclick="showLoading()">Scrape & Analyze</button>
    </form>

    <div id="loadingOverlay">
        Loading... please wait
    </div>

    <?php if (!empty($data)): ?>
        <h2 class="mt-4">Result</h2>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Tanggal</th>
                    <th>Isi (preview)</th>
                    <th>Jumlah Kata</th>
                    <th>Panjang Rata-rata Kalimat</th>
                    <th>Keyword AI/Teknologi</th>
                    <th>Source</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['title']) ?></td>
                        <td><?= htmlspecialchars(dateFormat($row['date'])) ?></td>
                        <td><?= htmlspecialchars(mb_substr($row['content'], 0, 300)) ?></td>
                        <td><?= $row['word_count'] ?></td>
                        <td><?= round($row['avg_sentence_length'], 2) ?></td>
                        <td><?= $row['keyword_count'] ?></td>
                        <td><a href="<?= htmlspecialchars($row['source']) ?>" target="_blank">link</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <a 
            href="news-scraper.csv" 
            download 
            class="btn btn-success mt-3"
        >
            Download CSV
        </a>
    <?php endif; ?>

   <?php if (file_exists(__DIR__ . '/scrape.log')): ?>
        <div class="mt-3">
            <h5 style="cursor:pointer;" onclick="toggleLog()">Last logs (scrape.log) ▼</h5>

            <pre id="logBox" style="display:none; max-height:300px; overflow:auto; background:#f8f9fa; padding:10px; border:1px solid #eee;">
                <?= htmlspecialchars(implode("\n", array_slice(array_reverse(file(__DIR__ . '/scrape.log', FILE_IGNORE_NEW_LINES)), 0, 30))) ?>
            </pre>
        </div>

        <script>
            function toggleLog() {
                const box = document.getElementById('logBox');
                box.style.display = box.style.display === 'none' ? 'block' : 'none';
            }
        </script>
    <?php endif; ?>
</body>
</html>