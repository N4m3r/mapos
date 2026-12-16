<?php
/**
 * Abertura dos PDFs do RH (mPDF): o CSS é o assets/dist/pdf.css, o mesmo dos
 * relatórios (o pdf_create troca o link pelo arquivo local, ver mpdf_css_local()).
 * O mPDF não lê flex nem grade: o layout usa tabelas. Fecha com rh/partes/pdf-fim.
 */
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <title>Map-OS</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/dist/pdf.css')) ?>" />
</head>

<body>
