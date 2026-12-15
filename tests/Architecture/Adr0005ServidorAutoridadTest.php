<?php

declare(strict_types=1);

namespace Gimnasio\Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class Adr0005ServidorAutoridadTest extends TestCase
{
    private const SQL_KEYWORD = '/\b(SELECT|INSERT|UPDATE|DELETE|FROM|WHERE|VALUES|SET|ORDER BY)\b/';

    private const SHELL_FUNCTIONS = ['exec', 'system', 'shell_exec', 'passthru', 'proc_open', 'popen', 'pcntl_exec'];

    private const SERVER_CODE = ['config', 'models', 'controllers', 'views', 'public'];

    private const WRITE_ACTIONS_THAT_VALIDATE = ['store', 'update'];

    public function testCadaClaseDeReglasTieneSusPruebas(): void
    {
        $missing = [];
        foreach (ProjectSources::phpFiles('models') as $model) {
            $class = basename($model, '.php');
            if (str_ends_with($class, 'Rules') && !ProjectSources::exists('tests/' . $class . 'Test.php')) {
                $missing[] = sprintf('%s no tiene tests/%sTest.php', $model, $class);
            }
        }

        $this->assertSame([], $missing, 'ADR-0005: las reglas del servidor se prueban sin base de datos');
    }

    public function testStoreYUpdateValidanEnElServidor(): void
    {
        $violations = [];
        foreach (ProjectSources::controllerMap() as $class) {
            foreach (ProjectSources::publicActions($class) as $action) {
                $mustValidate = in_array($action->getName(), self::WRITE_ACTIONS_THAT_VALIDATE, true);
                if ($mustValidate && !str_contains(ProjectSources::methodBody($action), 'validate(')) {
                    $violations[] = sprintf('%s::%s guarda sin validar', $class, $action->getName());
                }
            }
        }

        $this->assertSame([], $violations, 'ADR-0005: el servidor valida cada petición');
    }

    public function testLasVistasTomanSusLimitesDeLasReglasDelServidor(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('views') as $view) {
            $violations = array_merge($violations, ProjectSources::patternLocations($view, '/maxlength="\d/'));
        }

        $this->assertSame([], $violations, 'ADR-0005: los límites del formulario salen de las constantes de *Rules');
    }

    public function testTodaSalidaDeLasVistasEstaEscapada(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('views') as $view) {
            $violations = array_merge($violations, $this->unescapedOutputs($view));
        }

        $this->assertSame([], $violations, 'ADR-0005: el servidor entrega HTML sin datos sin escapar');
    }

    public function testLosModelosUsanSoloSentenciasPreparadasSinSqlArmadoConVariables(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('models') as $model) {
            $violations = array_merge(
                $violations,
                ProjectSources::textLocations($model, ['->query(', '->exec(']),
                $this->sqlBuiltWithVariables($model)
            );
        }

        $this->assertSame([], $violations, 'ADR-0005: los datos variables viajan como parámetros');
    }

    public function testNingunArchivoDelServidorEjecutaComandosDelSistema(): void
    {
        $violations = [];
        foreach (self::SERVER_CODE as $directory) {
            foreach (ProjectSources::phpFiles($directory) as $file) {
                $violations = array_merge($violations, $this->shellCalls($file));
            }
        }

        $this->assertSame([], $violations, 'ADR-0005: el servidor no ejecuta código ni comandos dinámicos');
    }

    private function sqlBuiltWithVariables(string $file): array
    {
        $tokens = array_values(array_filter(
            token_get_all(ProjectSources::read($file)),
            static fn ($token): bool => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
        ));

        $violations = [];
        $insideString = false;
        $stringText = '';
        $stringHasVariable = false;
        foreach ($tokens as $index => $token) {
            if ($token === '"' || (is_array($token) && in_array($token[0], [T_START_HEREDOC, T_END_HEREDOC], true))) {
                if ($insideString && $stringHasVariable && preg_match(self::SQL_KEYWORD, $stringText) === 1) {
                    $violations[] = sprintf('%s: SQL con variables interpoladas cerca de «%s»', $file, trim(substr($stringText, 0, 40)));
                }
                $insideString = !$insideString;
                $stringText = '';
                $stringHasVariable = false;
                continue;
            }
            if ($insideString) {
                $stringText .= is_array($token) ? $token[1] : $token;
                $stringHasVariable = $stringHasVariable || (is_array($token) && $token[0] === T_VARIABLE);
                continue;
            }
            if ($this->concatenatesSqlWithVariable($tokens, $index)) {
                $violations[] = sprintf('%s:%d SQL concatenado con una variable', $file, $token[2]);
            }
        }

        return $violations;
    }

    private function concatenatesSqlWithVariable(array $tokens, int $index): bool
    {
        $token = $tokens[$index];
        if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
            return false;
        }
        if (preg_match(self::SQL_KEYWORD, $token[1]) !== 1) {
            return false;
        }
        $next = $tokens[$index + 1] ?? null;
        $afterNext = $tokens[$index + 2] ?? null;
        $previous = $tokens[$index - 1] ?? null;
        $beforePrevious = $tokens[$index - 2] ?? null;

        $variableAfter = $next === '.' && is_array($afterNext) && $afterNext[0] === T_VARIABLE;
        $variableBefore = $previous === '.' && is_array($beforePrevious) && $beforePrevious[0] === T_VARIABLE;

        return $variableAfter || $variableBefore;
    }

    private function shellCalls(string $file): array
    {
        $tokens = array_values(array_filter(
            token_get_all(ProjectSources::read($file)),
            static fn ($token): bool => !is_array($token) || $token[0] !== T_WHITESPACE
        ));

        $violations = [];
        foreach ($tokens as $index => $token) {
            if ($token === '`') {
                $violations[] = sprintf('%s: usa el operador de comillas invertidas', $file);
                continue;
            }
            if (!is_array($token)) {
                continue;
            }
            if ($token[0] === T_EVAL) {
                $violations[] = sprintf('%s:%d usa eval', $file, $token[2]);
                continue;
            }
            $isFunctionCall = $token[0] === T_STRING
                && in_array(strtolower($token[1]), self::SHELL_FUNCTIONS, true)
                && ($tokens[$index + 1] ?? null) === '('
                && !$this->isMemberOrDeclaration($tokens[$index - 1] ?? null);
            if ($isFunctionCall) {
                $violations[] = sprintf('%s:%d llama a %s()', $file, $token[2], $token[1]);
            }
        }

        return $violations;
    }

    private function unescapedOutputs(string $view): array
    {
        $tokens = array_values(array_filter(
            token_get_all(ProjectSources::read($view)),
            static fn ($token): bool => !is_array($token) || $token[0] !== T_WHITESPACE
        ));

        $violations = [];
        foreach ($tokens as $index => $token) {
            $startsOutput = is_array($token) && in_array($token[0], [T_ECHO, T_PRINT, T_OPEN_TAG_WITH_ECHO], true);
            if ($startsOutput && !$this->outputIsOnlyEscapedCall($tokens, $index + 1)) {
                $violations[] = sprintf('%s:%d salida sin htmlspecialchars', $view, $token[2]);
            }
        }

        return $violations;
    }

    private function outputIsOnlyEscapedCall(array $tokens, int $start): bool
    {
        $function = $tokens[$start] ?? null;
        if (!is_array($function) || $function[0] !== T_STRING || $function[1] !== 'htmlspecialchars') {
            return false;
        }
        if (($tokens[$start + 1] ?? null) !== '(') {
            return false;
        }

        $depth = 0;
        for ($index = $start + 1, $count = count($tokens); $index < $count; $index++) {
            $depth += $this->parenthesisDelta($tokens[$index]);
            if ($depth === 0) {
                $next = $tokens[$index + 1] ?? null;

                return $next === ';' || (is_array($next) && $next[0] === T_CLOSE_TAG);
            }
        }

        return false;
    }

    private function parenthesisDelta(mixed $token): int
    {
        if ($token === '(') {
            return 1;
        }

        return $token === ')' ? -1 : 0;
    }

    private function isMemberOrDeclaration(mixed $previous): bool
    {
        return is_array($previous)
            && in_array($previous[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true);
    }
}
