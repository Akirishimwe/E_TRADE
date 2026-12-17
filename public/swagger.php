<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="no-referrer">
  <title>E-TRADE API | Swagger UI</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui.css" crossorigin="anonymous">
  <style>body{margin:0;background:#f4f7f8}.top{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 22px;background:#102b3f;color:#fff;font:14px/1.4 system-ui,sans-serif}.top strong{letter-spacing:.08em}.top a{color:#c4f1e9;text-decoration:none}.swagger-ui .topbar{display:none}</style>
</head>
<body>
  <header class="top"><strong>E-TRADE API · Swagger UI</strong><a href="/app">Back to shop dashboard</a></header>
  <div id="swagger-ui"></div>
  <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui-bundle.js" crossorigin="anonymous"></script>
  <script>
    window.onload = () => {
      window.ui = SwaggerUIBundle({
        url: '/docs',
        dom_id: '#swagger-ui',
        deepLinking: true,
        displayRequestDuration: true,
        tryItOutEnabled: true,
        persistAuthorization: false,
        supportedSubmitMethods: ['get', 'post', 'put', 'patch', 'delete'],
        requestInterceptor: request => {
          const requestUrl = new URL(request.url, window.location.href);
          const token = localStorage.getItem('etrade_token');
          if (requestUrl.origin === window.location.origin && requestUrl.pathname.startsWith('/api/') && token) {
            request.headers = {...(request.headers || {}), Authorization: `Bearer ${token}`};
          }
          return request;
        }
      });
    };
  </script>
</body>
</html>
