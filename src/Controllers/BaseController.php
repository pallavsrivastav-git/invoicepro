<?php
namespace App\Controllers;

class BaseController {

    protected function view(string $template, array $data = []): void {
        extract($data);
        $viewFile = ROOT . '/src/Views/' . $template . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(500);
            die("View not found: $template");
        }
        ob_start();
        include $viewFile;
        $content = ob_get_clean();
        include ROOT . '/src/Views/layouts/app.php';
    }

    protected function authView(string $template, array $data = []): void {
        extract($data);
        $viewFile = ROOT . '/src/Views/' . $template . '.php';
        ob_start();
        include $viewFile;
        $content = ob_get_clean();
        include ROOT . '/src/Views/layouts/auth.php';
    }

    protected function json(array $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function redirect(string $url): void {
        header("Location: $url");
        exit;
    }

    protected function pdf(string $content, string $filename): void {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    protected function notFound(): void {
        http_response_code(404);
        include ROOT . '/src/Views/errors/404.php';
        exit;
    }
}
