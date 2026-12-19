<?php

namespace Tests\Feature;

use Tests\TestCase;

class ArchitecturalFreezeTest extends TestCase
{
    private string $controllersPath;
    private array $allControllersPaths;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controllersPath = base_path('app/Http/Controllers');
        $this->allControllersPaths = [
            base_path('app/Http/Controllers'),
            base_path('app/Modules'),
            base_path('app/Shared'),
        ];
    }

    /**
     * Mantiene la verificación histórica estricta de app/Http/Controllers.
     */
    public function test_controllers_do_not_violate_core_freeze_rules(): void
    {
        if (!file_exists($this->controllersPath)) {
            $this->markTestSkipped('Controllers path does not exist');
        }

        $files = $this->getPhpFilesRecursive($this->controllersPath);
        $violations = [];

        $forbiddenMethods = ['save', 'update', 'delete', 'increment', 'decrement'];
        $forbiddenStaticMethods = ['create', 'update', 'delete', 'save'];
        $forbiddenProperties = ['status', 'current_stock'];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            $tokens = token_get_all($content);
            $count = count($tokens);

            for ($i = 0; $i < $count; $i++) {
                $token = $tokens[$i];

                if (is_array($token) && ($token[0] === T_OBJECT_OPERATOR || (defined('T_NULLSAFE_OBJECT_OPERATOR') && $token[0] === T_NULLSAFE_OBJECT_OPERATOR))) {
                    $nextToken = $this->getNextNonWhitespaceToken($tokens, $i);
                    if ($nextToken && is_array($nextToken) && $nextToken[0] === T_STRING) {
                        $name = $nextToken[1];
                        if (in_array($name, $forbiddenMethods, true)) {
                            $violations[] = sprintf(
                                "File %s (Line %d): Forbidden method call ->%s() in Controller",
                                basename($file),
                                $nextToken[2],
                                $name
                            );
                        }
                        if (in_array($name, $forbiddenProperties, true)) {
                            $afterName = $this->getNextNonWhitespaceToken($tokens, $i + 2);
                            if ($afterName === '=') {
                                $violations[] = sprintf(
                                    "File %s (Line %d): Forbidden direct property mutation ->%s = ... in Controller",
                                    basename($file),
                                    $nextToken[2],
                                    $name
                                );
                            }
                        }
                    }
                }

                if (is_array($token) && $token[0] === T_PAAMAYIM_NEKUDOTAYIM) {
                    $nextToken = $this->getNextNonWhitespaceToken($tokens, $i);
                    if ($nextToken && is_array($nextToken) && $nextToken[0] === T_STRING) {
                        $name = $nextToken[1];
                        if (in_array($name, $forbiddenStaticMethods, true)) {
                            $violations[] = sprintf(
                                "File %s (Line %d): Forbidden static Model call ::%s() in Controller",
                                basename($file),
                                $nextToken[2],
                                $name
                            );
                        }
                    }
                }

                if (is_array($token) && $token[0] === T_NEW) {
                    $nextToken = $this->getNextNonWhitespaceToken($tokens, $i);
                    if ($nextToken && is_array($nextToken) && $nextToken[0] === T_STRING) {
                        $className = $nextToken[1];
                        if (str_ends_with($className, 'Service') || str_ends_with($className, 'Engine') || str_ends_with($className, 'Action')) {
                            $violations[] = sprintf(
                                "File %s (Line %d): Forbidden direct instantiation 'new %s' in Controller. Use Dependency Injection.",
                                basename($file),
                                $nextToken[2],
                                $className
                            );
                        }
                    }
                }
            }
        }

        $this->assertEmpty(
            $violations,
            "Architectural Core Freeze Violations Found:\n" . implode("\n", $violations)
        );
    }

    /**
     * Extensión de Freeze: Prohibición de operaciones DDL en tiempo de petición en todos los controladores.
     */
    public function test_all_controllers_contain_no_request_time_ddl(): void
    {
        $allControllers = $this->getAllModuleControllers();
        $ddlViolations = [];

        foreach ($allControllers as $file) {
            $content = file_get_contents($file);
            if (preg_match('/\b(Schema::drop|Schema::create|Schema::table|DROP\s+TABLE|ALTER\s+TABLE|TRUNCATE\s+TABLE)\b/i', $content, $matches)) {
                $ddlViolations[] = sprintf("File %s: Forbidden DDL operation '%s'", basename($file), $matches[0]);
            }
        }

        $this->assertEmpty($ddlViolations, "Request-time DDL detected in controllers:\n" . implode("\n", $ddlViolations));
    }

    /**
     * Extensión de Freeze: Prohibición de mutación directa de estados de pedido o pago fuera de autoridades.
     */
    public function test_all_controllers_do_not_mutate_order_or_payment_status_directly(): void
    {
        $allControllers = $this->getAllModuleControllers();
        $violations = [];

        foreach ($allControllers as $file) {
            $content = file_get_contents($file);
            if (preg_match('/\$order->status\s*=|Order::.*update\s*\(\s*\[.*status/is', $content)) {
                $violations[] = sprintf("File %s: Direct order status mutation detected outside OrderLifecycleService", basename($file));
            }
            if (preg_match('/\$payment->status\s*=|Payment::.*update\s*\(\s*\[.*status/is', $content)) {
                $violations[] = sprintf("File %s: Direct payment status mutation detected outside PaymentAuthorityService", basename($file));
            }
        }

        $this->assertEmpty($violations, "Status authority bypass detected in controllers:\n" . implode("\n", $violations));
    }

    /**
     * Extensión de Freeze: Prohibición de mutación directa de stock de inventario fuera de InventoryService.
     */
    public function test_all_controllers_do_not_mutate_inventory_current_stock_directly(): void
    {
        $allControllers = $this->getAllModuleControllers();
        $violations = [];

        foreach ($allControllers as $file) {
            $content = file_get_contents($file);
            if (preg_match('/\$item->current_stock\s*=|->increment\s*\(\s*[\'"]current_stock/i', $content)) {
                $violations[] = sprintf("File %s: Direct inventory current_stock mutation detected", basename($file));
            }
        }

        $this->assertEmpty($violations, "Inventory authority bypass detected in controllers:\n" . implode("\n", $violations));
    }

    /**
     * Extensión de Freeze: Resolución de servicios mediante inyección o contenedor (no new Service/Engine).
     */
    public function test_all_controllers_use_container_resolution_for_domain_services(): void
    {
        $allControllers = $this->getAllModuleControllers();
        $violations = [];

        foreach ($allControllers as $file) {
            $content = file_get_contents($file);
            if (preg_match_all('/new\s+([A-Z][A-Za-z0-9_]*(?:Service|Engine))\b/', $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[1] as $match) {
                    $violations[] = sprintf("File %s: Forbidden manual instantiation 'new %s'. Use app() or constructor DI.", basename($file), $match[0]);
                }
            }
        }

        $this->assertEmpty($violations, "Manual service instantiations detected in controllers:\n" . implode("\n", $violations));
    }

    private function getAllModuleControllers(): array
    {
        $all = [];
        foreach ($this->allControllersPaths as $path) {
            if (file_exists($path)) {
                $all = array_merge($all, $this->getPhpFilesRecursive($path, 'Controller.php'));
            }
        }
        return array_unique($all);
    }

    private function getPhpFilesRecursive(string $dir, ?string $filterSuffix = null): array
    {
        $files = [];
        if (!is_dir($dir)) return $files;
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $files = array_merge($files, $this->getPhpFilesRecursive($path, $filterSuffix));
            } elseif ($filterSuffix !== null) {
                if (str_ends_with($item, $filterSuffix)) {
                    $files[] = $path;
                }
            } elseif (str_ends_with($item, '.php')) {
                $files[] = $path;
            }
        }
        return $files;
    }

    private function getNextNonWhitespaceToken(array $tokens, int $currentIndex)
    {
        $count = count($tokens);
        for ($j = $currentIndex + 1; $j < $count; $j++) {
            $t = $tokens[$j];
            if (is_array($t) && ($t[0] === T_WHITESPACE || $t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
                continue;
            }
            return $t;
        }
        return null;
    }
}
