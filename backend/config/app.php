<?php
declare(strict_types=1);

define('BASE_URL', '/quickprint-queue');
define('PORTFOLIO_URL', 'https://johari-dev.vercel.app/');
define('UPLOAD_DIR', dirname(__DIR__, 2) . '/uploads');
define('MAX_UPLOAD_BYTES', 10 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', 'pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,txt');
