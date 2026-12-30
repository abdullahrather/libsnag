<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Scanner;
use PHPUnit\Framework\Attributes\DataProvider;

final class ScannerTest extends ProjectTestCase
{
    private const string MAILER = "<?php\nclass PHPMailer {\n  public \$Version = '5.2.7';\n  public function addAddress(\$a) {}\n}";

    public function test_tells_where_the_copy_is(): void
    {
        $this->write('app/lib/mail/class.phpmailer.php', self::MAILER);
        $this->write('index.php', '<?php echo 1;');
        $this->write('README.md', self::MAILER);

        $result = $this->scan();

        self::assertSame('app/lib/mail/class.phpmailer.php', $result->copies[0]->file);
        self::assertSame(2, $result->files);
    }

    #[DataProvider('composerFiles')]
    public function test_leaves_out_what_composer_installed(string $file, string $json): void
    {
        $this->write('vendor/phpmailer/phpmailer/class.phpmailer.php', self::MAILER);
        $this->write($file, $json);

        $result = $this->scan();

        self::assertSame([], $result->copies);
        self::assertSame(1, $result->managed);
    }

    /** @return iterable<string, array{string, string}> */
    public static function composerFiles(): iterable
    {
        yield 'lock file' => ['composer.lock', '{"packages":[{"name":"phpmailer/phpmailer","version":"5.2.7"}]}'];
        yield 'lock file, for development' => ['composer.lock', '{"packages":[],"packages-dev":[{"name":"PHPMailer/PHPMailer"}]}'];
        yield 'installed.json of Composer 2' => ['vendor/composer/installed.json', '{"packages":[{"name":"phpmailer/phpmailer"}]}'];
        yield 'installed.json of Composer 1' => ['vendor/composer/installed.json', '[{"name":"phpmailer/phpmailer"}]'];
    }

    public function test_a_second_copy_beside_the_lock_file_still_counts(): void
    {
        $this->write('composer.lock', '{"packages":[{"name":"phpmailer/phpmailer"}]}');
        $this->write('vendor/phpmailer/phpmailer/class.phpmailer.php', self::MAILER);
        $this->write('old/class.phpmailer.php', self::MAILER);

        self::assertSame(['phpmailer/phpmailer 5.2.7'], $this->found());
    }

    #[DataProvider('placesOutsideVendor')]
    public function test_a_lock_file_covers_only_its_own_vendor_folder(string $lock, string $folder): void
    {
        $this->write($lock, '{"packages":[{"name":"phpmailer/phpmailer"}]}');
        $this->write("shop/$folder/phpmailer/phpmailer/class.phpmailer.php", self::MAILER);

        self::assertCount(1, Scanner::scan("$this->project/shop")->copies);
    }

    /** @return iterable<string, array{string, string}> */
    public static function placesOutsideVendor(): iterable
    {
        yield 'lock file of the folder above' => ['composer.lock', '.'];
        yield 'copy in another folder' => ['shop/composer.lock', 'lib'];
    }

    public function test_a_vendor_folder_the_lock_file_does_not_name_counts(): void
    {
        $this->write('composer.lock', '{"packages":[{"name":"monolog/monolog"}]}');
        $this->write('vendor/phpmailer/phpmailer/class.phpmailer.php', self::MAILER);

        self::assertSame(['phpmailer/phpmailer 5.2.7'], $this->found());
    }

    public function test_a_broken_lock_file_hides_nothing(): void
    {
        $this->write('composer.lock', '{"packages":');
        $this->write('vendor/phpmailer/phpmailer/class.phpmailer.php', self::MAILER);

        self::assertSame(['phpmailer/phpmailer 5.2.7'], $this->found());
    }

    public function test_skips_folders_without_code_of_the_project(): void
    {
        $this->write('.git/x.php', self::MAILER);
        $this->write('node_modules/a/x.php', self::MAILER);

        self::assertSame([], $this->found());
    }

    public function test_does_not_follow_links(): void
    {
        $this->write('lib/x.php', self::MAILER);
        if (! @symlink("$this->project/lib", "$this->project/link")) {
            self::markTestSkipped('Links are not allowed here.');
        }
        symlink($this->project, "$this->project/lib/loop");

        self::assertCount(1, $this->scan()->copies);
    }

    public function test_names_folders_it_cannot_read(): void
    {
        $this->write('closed/x.php', self::MAILER);
        chmod("$this->project/closed", 0);
        $readable = is_readable("$this->project/closed");
        $result = $this->scan();
        chmod("$this->project/closed", 0755);
        if ($readable) {
            self::markTestSkipped('This user can read everything.');
        }

        self::assertSame(['closed'], $result->unreadable);
    }
}
