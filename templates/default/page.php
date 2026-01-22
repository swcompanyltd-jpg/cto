<?php
?><!doctype html>
<html lang="<?php echo htmlspecialchars($language); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page['question']); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <link rel="stylesheet" href="template/page.css">
</head>
<body>
    <header class="site-header">
        <a href="index.html" class="logo">Amazon FAQ Generator</a>
    </header>
    <main class="content">
        <article>
            <h1><?php echo htmlspecialchars($page['question']); ?></h1>
            <div class="answer">
                <?php echo $page['answer']; ?>
            </div>
            <?php echo $ctaHtml; ?>
        </article>
        <aside class="sidebar">
            <h2>Product Snapshot</h2>
            <?php echo $productCard; ?>
            <p class="availability"><?php echo htmlspecialchars($product['availability']); ?></p>
        </aside>
    </main>
    <footer class="site-footer">
        <p><?php echo htmlspecialchars($disclosure); ?></p>
        <p class="image-attribution">Product images © Amazon.com, Inc. or its affiliates.</p>
    </footer>
</body>
</html>
