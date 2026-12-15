<?php

declare(strict_types=1);

namespace Gimnasio\Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class Adr0004PostConTokenCsrfTest extends TestCase
{
    private const GUARD_CALL = 'RequestGuard::requirePostWithValidToken(';

    private const POST_FORM = '/<form\b[^>]*method="post"[^>]*>(.*?)<\/form>/is';

    private const LINK_HREF = '/<a\b[^>]*href="([^"]*)"/i';

    public function testLasAccionesQueModificanExigenPostYTokenAntesDeHacerNada(): void
    {
        $violations = [];
        foreach (ProjectSources::controllerMap() as $class) {
            foreach (ProjectSources::publicActions($class) as $action) {
                if (ProjectSources::isReadAction($action->getName())) {
                    continue;
                }
                if (!str_starts_with(ProjectSources::methodBody($action), self::GUARD_CALL)) {
                    $violations[] = sprintf('%s::%s no empieza con %s', $class, $action->getName(), self::GUARD_CALL);
                }
            }
        }

        $this->assertSame([], $violations, 'ADR-0004: solo index, create, edit, show e history se atienden por GET');
    }

    public function testLasAccionesDeLecturaNoLeenElCuerpoDeLaPeticion(): void
    {
        $violations = [];
        foreach (ProjectSources::controllerMap() as $class) {
            foreach (ProjectSources::publicActions($class) as $action) {
                $isRead = ProjectSources::isReadAction($action->getName());
                if ($isRead && str_contains(ProjectSources::methodBody($action), '$_POST')) {
                    $violations[] = sprintf('%s::%s es de lectura y lee $_POST', $class, $action->getName());
                }
            }
        }

        $this->assertSame([], $violations, 'ADR-0004: una acción de lectura no recibe cambios');
    }

    public function testTodoFormularioPostLlevaElToken(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('views') as $view) {
            $text = ProjectSources::read($view);
            preg_match_all(self::POST_FORM, $text, $forms, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($forms as $form) {
                if (!str_contains($form[1][0], 'csrf_field.php')) {
                    $violations[] = sprintf('%s:%d formulario POST sin token', $view, ProjectSources::lineOf($text, $form[0][1]));
                }
            }
        }

        $this->assertSame([], $violations, 'ADR-0004: todo formulario POST incluye views/partials/csrf_field.php');
    }

    public function testNingunEnlaceLlevaAUnaAccionQueModifica(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('views') as $view) {
            $text = ProjectSources::read($view);
            preg_match_all(self::LINK_HREF, $text, $links, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($links as $link) {
                foreach (ProjectSources::routesIn($link[1][0]) as $route) {
                    if (!ProjectSources::isReadAction($route['action'])) {
                        $violations[] = sprintf(
                            '%s:%d enlace GET a %s',
                            $view,
                            ProjectSources::lineOf($text, $link[0][1]),
                            $route['action']
                        );
                    }
                }
            }
        }

        $this->assertSame([], $violations, 'ADR-0004 reemplaza a ADR-0003: ningún GET modifica datos');
    }

    public function testLaSesionUsaUnaCookieProtegidaYElTokenSeComparaSeguro(): void
    {
        $csrf = ProjectSources::read('controllers/CsrfToken.php');

        $this->assertStringContainsString("'cookie_httponly' => true", $csrf);
        $this->assertStringContainsString("'cookie_samesite' => 'Lax'", $csrf);
        $this->assertStringContainsString("'use_strict_mode' => true", $csrf);
        $this->assertStringContainsString('random_bytes(', $csrf);
        $this->assertStringContainsString('hash_equals(', $csrf);
    }
}
