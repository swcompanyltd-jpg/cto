<?php

declare(strict_types=1);

class TemplateLoader
{
    private string $template;
    private string $templatePath;

    public function __construct(string $template)
    {
        $this->template = $template;
        $this->templatePath = __DIR__ . '/../templates/' . $template;

        if (!is_dir($this->templatePath)) {
            $this->template = 'default';
            $this->templatePath = __DIR__ . '/../templates/default';
        }
    }

    public function renderPage(array $data): string
    {
        return $this->render($this->templatePath . '/page.php', $data);
    }

    public function renderIndex(array $data): string
    {
        return $this->render($this->templatePath . '/index.php', $data);
    }

    public function copyAssets(string $outputPath): void
    {
        $cssSource = $this->templatePath . '/page.css';
        $indexCssSource = $this->templatePath . '/index.css';
        $templateDir = $outputPath . '/template';

        if (!is_dir($templateDir)) {
            mkdir($templateDir, 0777, true);
        }

        if (file_exists($cssSource)) {
            copy($cssSource, $templateDir . '/page.css');
        }

        if (file_exists($indexCssSource)) {
            copy($indexCssSource, $templateDir . '/index.css');
        }
    }

    private function render(string $path, array $data): string
    {
        ob_start();
        extract($data, EXTR_SKIP);
        include $path;
        return (string) ob_get_clean();
    }
}
