<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Fingerprint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FingerprintTest extends TestCase
{
    private const string CODE = "<?php\n\nnamespace Mail\\Sender;\n\nuse Mail\\Errors\\Failure;\n\n/** Sends. */\nclass Sender\n{\n    const VERSION = '1.2';\n\n    public function send(\$to)\n    {\n        // Nobody there\n        if (! strlen(\$to)) return 'Mail\\\\Errors\\\\Failure';\n        throw new Failure(\"No\\n\");\n    }\n}\n";

    #[DataProvider('sameCode')]
    public function test_stays_the_same(string $code): void
    {
        self::assertSame(Fingerprint::of(self::CODE), Fingerprint::of($code));
    }

    /** @return iterable<string, array{string}> */
    public static function sameCode(): iterable
    {
        yield 'Windows line endings' => [str_replace("\n", "\r\n", self::CODE)];
        yield 'other spacing' => [str_replace('    ', "\t", self::CODE)];
        yield 'other comments' => [str_replace(['Sends.', 'Nobody there'], ['Sends a mail.', ''], self::CODE)];
        yield 'renamed by a tool that puts a prefix in front of namespaces' => ["<?php\n\nnamespace Shop\\Deps\\Mail\\Sender;\n\nuse Shop\\Deps\\Mail\\Errors\\Failure;\nclass Sender\n{\n    const VERSION = '1.2';\n    public function send(\$to)\n    {\n        if (!\\strlen(\$to)) {\n            return 'Shop\\\\Deps\\\\Mail\\\\Errors\\\\Failure';\n        }\n        throw new Failure(\"No\\n\");\n    }\n}\n"];
    }

    #[DataProvider('otherCode')]
    public function test_changes_with_the_code(string $old, string $new): void
    {
        self::assertNotSame(Fingerprint::of(self::CODE), Fingerprint::of(str_replace($old, $new, self::CODE)));
    }

    #[DataProvider('sameMeaning')]
    public function test_does_not_care_how_it_is_written(string $one, string $other): void
    {
        self::assertSame(Fingerprint::of("<?php $one"), Fingerprint::of("<?php $other"));
    }

    /** @return iterable<string, array{string, string}> */
    public static function sameMeaning(): iterable
    {
        yield 'numbers' => ['$a = 0xC0 + 0x0F + .567 + 0.;', '$a = 0xc0 + 0xf + 0.5669999999999999 + 0.0;'];
        yield 'arrays' => ['$a = array(1, array(2));', '$a = [1, [2]];'];
        yield 'strings' => [<<<'PHP'
            $a = '/<\\?\d/'; $b = 'Tool\Name'; $c = "x";
            PHP, <<<'PHP'
            $a = '/<\?\d/'; $b = 'My\Tool\Name'; $c = 'x';
            PHP];
        yield 'imports' => ['use A\B; use function A\c; class D { use B; }', 'class D { use \X\A\B; }'];
        yield 'attributes' => ['function a(#[\SensitiveParameter] $b, #[C([1])] $d) {}', 'function a($b, $d) {}'];
    }

    /** @return iterable<string, array{string, string}> */
    public static function otherCode(): iterable
    {
        yield 'another version' => ['1.2', '1.3'];
        yield 'another condition' => ['! strlen', 'strlen'];
        yield 'another string' => ['No\\n', 'Yes'];
        yield 'another name' => ['new Failure', 'new Success'];
    }
}
