<?php

declare(strict_types=1);

namespace Libsnag;

final class Libraries
{
    /** @return list<Library> */
    public static function all(): array
    {
        return [
            new Library('phpmailer/phpmailer', 'PHPMailer', ['PHPMailer'], ['PHPMailer.php', 'class.phpmailer.php'],
                signs: ['function addAddress\b'],
                versions: ['\$Version\s*=\s*[\'"]{v}', 'const VERSION\s*=\s*[\'"]{v}']),

            new Library('dompdf/dompdf', 'dompdf', ['Dompdf'], ['Dompdf.php', 'dompdf.cls.php'],
                signs: ['function (load_html|loadHtml)\b', 'function render\b'],
                versionFiles: ['include/dompdf.cls.php' => '../VERSION', 'src/Dompdf.php' => '../VERSION']),

            new Library('tecnickcom/tcpdf', 'TCPDF', ['TCPDF'], ['tcpdf.php'],
                signs: ['function writeHTML\b', 'function AddPage\b'],
                versions: ['^//\s*Version\s*:\s*{v}', '\$tcpdf_version\s*=\s*\'{v}', '@version\s+{v}']),

            new Library('mpdf/mpdf', 'mPDF', ['mPDF'], ['Mpdf.php', 'mpdf.php'],
                signs: ['function WriteHTML\b', 'mPDF_VERSION|const VERSION\b'],
                versions: ['mPDF_VERSION\'\s*,\s*\'{v}', 'const VERSION\s*=\s*\'{v}']),

            new Library('phpoffice/phpexcel', 'PHPExcel', ['PHPExcel'], ['PHPExcel.php'],
                signs: ['function createSheet\b'],
                versions: ['@version\s+{v}'],
                versionFiles: ['Classes/PHPExcel.php' => '../changelog.txt']),

            new Library('phpoffice/phpspreadsheet', 'PhpSpreadsheet', ['Spreadsheet'], ['Spreadsheet.php'],
                signs: ['^namespace (\w+\\\\)*PhpOffice\\\\PhpSpreadsheet;', 'function createSheet\b'],
                versionFiles: ['src/PhpSpreadsheet/Spreadsheet.php' => '../../CHANGELOG.md']),

            new Library('smarty/smarty', 'Smarty', ['Smarty'], ['Smarty.php', 'Smarty.class.php'],
                signs: ['SMARTY_VERSION\s*=|\$_version\s*=\s*\'(Smarty-)?\d'],
                versions: ['(?:SMARTY_VERSION|\$_version)\s*=\s*\'(?:Smarty-)?{v}']),

            new Library('setasign/fpdi', 'FPDI', ['FPDI'], ['Fpdi.php', 'fpdi.php'],
                // Version 2 has the same class once more for TCPDF and tFPDF, in namespaces of their own.
                signs: ['function setSourceFile\b|use FpdiTrait;', '^namespace (\w+\\\\)*Fpdi;|\A(?!(?s:.*)^namespace )'],
                versions: ['const VERSION\s*=\s*\'{v}', 'FPDI_VERSION\'\s*,\s*\'{v}', 'FPDI - Version {v}']),

            new Library('ezyang/htmlpurifier', 'HTML Purifier', ['HTMLPurifier'], ['HTMLPurifier.php'],
                signs: ['function purify\b', 'HTMLPurifier_(Lexer|Generator|Strategy)'],
                versions: ['const VERSION\s*=\s*\'{v}', '\$version\s*=\s*\'{v}']),

            new Library('simplepie/simplepie', 'SimplePie', ['SimplePie'], ['SimplePie.php', 'simplepie.inc'],
                signs: ['function (set_)?feed_url\b'],
                versions: ['SIMPLEPIE_VERSION\'\s*,\s*\'{v}', 'const VERSION\s*=\s*\'{v}', '@version\s+{v}']),

            new Library('swiftmailer/swiftmailer', 'Swift Mailer', ['Swift'], ['Swift.php'],
                signs: ['function registerAutoload\b'],
                versionFiles: ['lib/classes/Swift.php' => '../../VERSION', 'classes/Swift.php' => '../../CHANGES']),

            new Library('codeigniter/framework', 'CodeIgniter', [], ['CodeIgniter.php'],
                signs: ['CI_VERSION\'?\s*[,=]\s*\'[1-3]\.'],
                versions: ['CI_VERSION\'?\s*[,=]\s*\'{v}']),

            new Library('codeigniter4/framework', 'CodeIgniter 4', ['CodeIgniter'], ['CodeIgniter.php'],
                signs: ['const CI_VERSION\s*=\s*\'4\.'],
                versions: ['const CI_VERSION\s*=\s*\'{v}']),

            new Library('twig/twig', 'Twig', ['Twig_Environment', 'Environment'], ['Environment.php'],
                signs: ['class Twig_Environment\b|^namespace (\w+\\\\)*Twig;', 'function loadTemplate\b'],
                versions: ['const VERSION\s*=\s*\'{v}']),

            new Library('guzzlehttp/guzzle', 'Guzzle', ['ClientInterface'], ['ClientInterface.php'],
                signs: ['^namespace (\w+\\\\)*GuzzleHttp;'],
                versions: ['const VERSION\s*=\s*\'{v}'],
                versionFiles: ['src/ClientInterface.php' => '../CHANGELOG.md']),

            new Library('phpseclib/phpseclib', 'phpseclib', ['Crypt_RSA', 'RSA'], ['RSA.php'],
                signs: ['class Crypt_RSA\b|^namespace (\w+\\\\)*phpseclib3?\\\\Crypt;', '^namespace |CRYPT_RSA_ENCRYPTION_'],
                versionFiles: ['phpseclib/Crypt/RSA.php' => '../../CHANGELOG.md']),
        ];
    }
}
