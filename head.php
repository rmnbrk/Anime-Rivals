<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Anime Rivals</title>

    <link href="https://fonts.googleapis.com/css2?family=Bangers&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="./styles/global.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="./styles/carte.css?v=<?= time(); ?>">

    <?php
    if (isset($pdo) && $pdo instanceof PDO) {
        $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
    }

    $page = basename($_SERVER['PHP_SELF'], '.php');
    $cssPage = "./styles/" . $page . ".css";

    if (file_exists($cssPage)) {
        echo '<link rel="stylesheet" href="' . $cssPage . '?v=' . time() . '">';
    }
    ?>
</head>