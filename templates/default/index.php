<?php
?><!doctype html>
<html lang="<?php echo htmlspecialchars($language); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">
    <link rel="stylesheet" href="template/index.css">
</head>
<body>
    <header class="site-header">
        <h1><?php echo htmlspecialchars($title); ?></h1>
        <p><?php echo htmlspecialchars($subtitle); ?></p>
    </header>
    <main class="content">
        <section class="product-highlight">
            <?php echo $productCard; ?>
        </section>
        <section class="faq-list">
            <h2>Frequently Asked Questions</h2>
            <ul>
                <?php foreach ($pages as $page): ?>
                    <li>
                        <a href="<?php echo htmlspecialchars($page['slug']); ?>.html">
                            <?php echo htmlspecialchars($page['question']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php echo $ctaHtml; ?>
    </main>
    <footer class="site-footer">
        <p><?php echo htmlspecialchars($disclosure); ?></p>
        <p class="image-attribution">Product images © Amazon.com, Inc. or its affiliates.</p>
    </footer>
</body>
</html>
