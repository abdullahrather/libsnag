<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Libraries;
use Libsnag\Library;
use PHPUnit\Framework\Attributes\DataProvider;

final class LibrariesTest extends ProjectTestCase
{
    /** @param array<string, string> $files */
    #[DataProvider('copies')]
    public function test_finds_the_library_and_its_version(string $expected, array $files): void
    {
        foreach ($files as $file => $text) {
            $this->write($file, $text);
        }

        self::assertSame([$expected], $this->found());
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function copies(): iterable
    {
        $mailer = "<?php\nclass PHPMailer {\n  var \$Version = \"1.73\";\n  function AddAddress(\$a) {}\n}";
        yield 'PHPMailer 1' => ['phpmailer/phpmailer 1.73', ['class.phpmailer.php' => $mailer]];
        yield 'PHPMailer, a candidate for a release' => ['phpmailer/phpmailer 2.0.0rc3', ['m.php' => str_replace('1.73', '2.0.0 rc3', $mailer)]];
        yield 'PHPMailer in a renamed file' => ['phpmailer/phpmailer 1.73', ['inc/mail5.inc' => $mailer]];
        yield 'PHPMailer with Windows line endings' => ['phpmailer/phpmailer 1.73', ['m.php' => str_replace("\n", "\r\n", $mailer)]];
        yield 'PHPMailer 6 on one line' => ['phpmailer/phpmailer 6.0.5', ['m.php' => "<?php\n namespace PHPMailer\\PHPMailer; use Exception; class PHPMailer { const VERSION = '6.0.5'; public function addAddress(\$a) {} }"]];
        yield 'FPDI 2 on one line' => ['setasign/fpdi 2.1.1', ['m.php' => "<?php\n namespace setasign\\Fpdi; use setasign\\X; class Fpdi extends FpdfTpl { use FpdiTrait; const VERSION = '2.1.1'; }"]];
        yield 'PHPMailer 6' => ['phpmailer/phpmailer 6.0.5', ['src/PHPMailer.php' => "<?php\nnamespace PHPMailer\\PHPMailer;\nclass PHPMailer\n{\n    const VERSION = '6.0.5';\n    public function addAddress(\$a) {}\n}"]];

        $dompdf = "<?php\nclass DOMPDF {\n  function load_html(\$s) {}\n  function render() {}\n}";
        yield 'dompdf' => ['dompdf/dompdf 0.6.1', ['dompdf/include/dompdf.cls.php' => $dompdf, 'dompdf/VERSION' => "0.6.1\n"]];
        yield 'dompdf without its version file' => ['dompdf/dompdf ?', ['dompdf/include/dompdf.cls.php' => $dompdf]];
        yield 'dompdf in another place, next to the version of the project' => ['dompdf/dompdf ?', ['lib/dompdf.cls.php' => $dompdf, 'VERSION' => '3.4.0']];

        yield 'TCPDF' => ['tecnickcom/tcpdf 6.2.13', ['tcpdf.php' => "<?php\n// File name   : tcpdf.php\n// Version     : 6.2.13\nclass TCPDF {\n\tpublic function AddPage() {}\n\tpublic function writeHTML(\$h) {}\n}"]];
        yield 'mPDF 6' => ['mpdf/mpdf 6.1.0', ['mpdf.php' => "<?php\ndefine('mPDF_VERSION','6.1');\nclass mPDF\n{\n\tfunction WriteHTML(\$h) {}\n}"]];
        yield 'mPDF 8' => ['mpdf/mpdf 8.0.10', ['src/Mpdf.php' => "<?php\nnamespace Mpdf;\nclass Mpdf implements \\Psr\\Log\\LoggerAwareInterface\n{\n\tconst VERSION = '8.0.10';\n\tpublic function WriteHTML(\$h) {}\n}"]];
        yield 'PHPExcel' => ['phpoffice/phpexcel 1.8.0', ['PHPExcel.php' => "<?php\n/**\n * @version    1.8.0, 2014-03-02\n */\nclass PHPExcel\n{\n    public function createSheet() {}\n}"]];
        yield 'PHPExcel from GitHub' => ['phpoffice/phpexcel 1.8.1', ['x/Classes/PHPExcel.php' => "<?php\n/**\n * @version    ##VERSION##, ##DATE##\n */\nclass PHPExcel\n{\n    public function createSheet() {}\n}", 'x/changelog.txt' => "**********\n* PHPExcel\n**********\n\n2015-04-30 (v1.8.1):\n- Bugfix\n\n2014-03-02 (v1.8.0):\n"]];
        yield 'PHPExcel with a licence at the top of its changelog' => ['phpoffice/phpexcel ?', ['x/Classes/PHPExcel.php' => "<?php\nclass PHPExcel\n{\n    public function createSheet() {}\n}", 'x/changelog.txt' => "**********\n* License as published by the Free Software Foundation; either\n* version 2.1 of the License\n**********\n"]];
        yield 'PhpSpreadsheet' => ['phpoffice/phpspreadsheet 1.18.0', ['x/src/PhpSpreadsheet/Spreadsheet.php' => "<?php\n\nnamespace PhpOffice\\PhpSpreadsheet;\n\nclass Spreadsheet\n{\n    public function createSheet() {}\n}", 'x/CHANGELOG.md' => "# Changelog\n\nBased on [Keep a Changelog](https://keepachangelog.com/en/1.0.0).\n\n## 1.18.0 - 2021-05-31\n\n## 1.17.1\n"]];
        yield 'Smarty 2' => ['smarty/smarty 2.6.26', ['Smarty.class.php' => "<?php\nclass Smarty\n{\n    var \$_version              = '2.6.26';\n}"]];
        yield 'Smarty 3' => ['smarty/smarty 3.1.13', ['Smarty.class.php' => "<?php\nclass Smarty extends Smarty_Internal_TemplateBase {\n    const SMARTY_VERSION = 'Smarty-3.1.13';\n}"]];
        yield 'FPDI 1' => ['setasign/fpdi 1.5.2', ['fpdi.php' => "<?php\n//\n//  FPDI - Version 1.5.2\n//\nclass FPDI extends FPDF_TPL\n{\n    public function setSourceFile(\$f) {}\n}"]];
        yield 'FPDI 2, which has its class three times' => ['setasign/fpdi 2.1.1', [
            'src/Fpdi.php' => "<?php\nnamespace setasign\\Fpdi;\nclass Fpdi extends FpdfTpl\n{\n    use FpdiTrait;\n    const VERSION = '2.1.1';\n}",
            'src/Tcpdf/Fpdi.php' => "<?php\nnamespace setasign\\Fpdi\\Tcpdf;\nclass Fpdi extends \\TCPDF\n{\n    use FpdiTrait;\n    const VERSION = '2.1.1';\n}",
        ]];
        yield 'HTML Purifier' => ['ezyang/htmlpurifier 4.10.0', ['HTMLPurifier.php' => "<?php\nclass HTMLPurifier\n{\n    public \$version = '4.10.0';\n    const VERSION = '4.10.0';\n    public function purify(\$h) {}\n    protected function parts() { return new HTMLPurifier_Generator(); }\n}"]];
        yield 'SimplePie' => ['simplepie/simplepie 1.3.1', ['simplepie.inc' => "<?php\ndefine('SIMPLEPIE_VERSION', '1.3.1');\nclass SimplePie\n{\n\tpublic function set_feed_url(\$u) {}\n}"]];
        yield 'SimplePie 1.0' => ['simplepie/simplepie ?', ['simplepie.php' => "<?php\nclass SimplePie {\n\tvar \$version = '1.0 Beta';\n\tfunction feed_url(\$url) {}\n}"]];
        yield 'Swift Mailer' => ['swiftmailer/swiftmailer 4.2.0', ['s/lib/classes/Swift.php' => "<?php\nabstract class Swift {\n  public static function registerAutoload() {}\n}", 's/VERSION' => "Swift-4.2.0-DEV\n"]];
        yield 'CodeIgniter 2' => ['codeigniter/framework 2.1.4', ['system/core/CodeIgniter.php' => "<?php\n\tdefine('CI_VERSION', '2.1.4');\n"]];
        yield 'CodeIgniter 3' => ['codeigniter/framework 3.1.0', ['system/core/CodeIgniter.php' => "<?php\n\tconst CI_VERSION = '3.1.0';\n"]];
        yield 'CodeIgniter 4' => ['codeigniter4/framework 4.1.2', ['system/CodeIgniter.php' => "<?php\nnamespace CodeIgniter;\nclass CodeIgniter\n{\n    public const CI_VERSION = '4.1.2';\n}"]];
        yield 'Twig 1' => ['twig/twig 1.35.0', ['Environment.php' => "<?php\nclass Twig_Environment\n{\n    const VERSION = '1.35.0';\n    public function loadTemplate(\$n) {}\n}"]];
        yield 'Twig 3 with a renamed namespace' => ['twig/twig 3.11.3', ['Environment.php' => "<?php\nnamespace Shop\\Deps\\Twig;\nclass Environment\n{\n    public const VERSION = '3.11.3';\n    public function loadTemplate(\$n) {}\n}"]];
        yield 'Guzzle 6' => ['guzzlehttp/guzzle 6.5.5', ['ClientInterface.php' => "<?php\nnamespace GuzzleHttp;\ninterface ClientInterface\n{\n    const VERSION = '6.5.5';\n}"]];
        yield 'Guzzle 7' => ['guzzlehttp/guzzle 7.4.1', ['g/src/ClientInterface.php' => "<?php\n\nnamespace GuzzleHttp;\n\ninterface ClientInterface\n{\n    public const MAJOR_VERSION = 7;\n}", 'g/CHANGELOG.md' => "# Change Log\n\n## 7.4.1 - 2021-12-06\n"]];
        yield 'phpseclib 1' => ['phpseclib/phpseclib ?', ['Crypt/RSA.php' => "<?php\ndefine('CRYPT_RSA_ENCRYPTION_OAEP', 1);\nclass Crypt_RSA\n{\n}"]];
        yield 'phpseclib 3' => ['phpseclib/phpseclib 3.0.14', ['p/phpseclib/Crypt/RSA.php' => "<?php\nnamespace phpseclib3\\Crypt;\nabstract class RSA extends AsymmetricKey\n{\n}", 'p/CHANGELOG.md' => "# Changelog\n\n## 3.0.14 - 2022-04-04\n"]];
    }

    public function test_every_library_has_an_example(): void
    {
        $examples = [];
        foreach (self::copies() as [$expected]) {
            $examples[] = explode(' ', $expected)[0];
        }

        self::assertSame([], array_values(array_diff(array_map(fn (Library $library): string => $library->package, Libraries::all()), $examples)));
    }

    #[DataProvider('lookalikes')]
    public function test_leaves_alone_what_only_looks_like_a_library(string $code): void
    {
        $this->write('src/File.php', $code);

        self::assertSame([], $this->found());
    }

    /** @return iterable<string, array{string}> */
    public static function lookalikes(): iterable
    {
        yield 'a wrapper with the same name' => ["<?php\n/** @version 1.0.2 */\nclass TCPDF extends TCPDF_LIBRARY {\n    public function Header() {}\n}"];
        yield 'the TCPDF writer of PhpSpreadsheet' => ["<?php\nnamespace PhpOffice\\PhpSpreadsheet\\Writer\\Pdf;\nclass Tcpdf extends Pdf\n{\n    public function save(\$f) { \$pdf->AddPage(); \$pdf->writeHTML(''); }\n}"];
        yield 'an own subclass' => ["<?php\nclass PHPMailer extends \\Vendor\\PHPMailer {\n    public function send() { \$this->addAddress('a'); }\n}"];
        yield 'an own Environment class' => ["<?php\nnamespace Shop;\nclass Environment\n{\n    const VERSION = '1.2.3';\n}"];
        yield 'an own Spreadsheet class' => ["<?php\nnamespace Shop;\nclass Spreadsheet\n{\n    public function createSheet() {}\n}"];
        yield 'an own Smarty class' => ["<?php\nclass Smarty extends Template_Lite{\n    function Smarty() {}\n}"];
        yield 'a wrapper around HTML Purifier' => ["<?php\nclass HtmlPurifier\n{\n    public static function purify(\$html) { return (new \\HTMLPurifier(\\HTMLPurifier_Config::createDefault()))->purify(\$html); }\n}"];
        yield 'a stand-in for mPDF' => ["<?php\nclass mpdf\n{\n    public function WriteHTML(\$h) { file_put_contents(\$this->file, \$h); }\n}"];
        yield 'Crypt_RSA of PEAR' => ["<?php\nclass Crypt_RSA extends Crypt_RSA_ErrorHandler\n{\n    function encrypt() { return \$this->pushError('', CRYPT_RSA_ERROR_NO_KEY); }\n}"];
        yield 'a class that is only mentioned' => ["<?php\n// class PHPMailer has a function addAddress\n\$Version = '5.2.7';"];
    }
}
