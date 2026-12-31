<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace Blockberg\Symfony\Tests;

use Blockberg\Symfony\BlockbergBundle;
use Blockberg\Symfony\Tests\Fixtures\TokenController;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * A small application around BlockbergBundle. Each test passes the options it needs; every distinct set of
 * options gets its own container cache directory.
 *
 * Options:
 *  - blockberg: array   the `blockberg` bundle configuration
 *  - security: bool     also load SecurityBundle with an in-memory user provider and one firewall (default false)
 *  - routes: bool       import the bundle's routes (default true)
 *  - csrf: bool         framework.csrf_protection (default true)
 *  - framework: array   extra framework configuration, merged over the defaults
 *  - services: array    id => class, or id => [class, [args]] or id => [class, [args], [flags]]; an arg starting with
 *                       "@" is a service reference; the flags are 'autoconfigure' => true and 'tags' => [names]
 *  - twig: array        extra twig configuration (for example form_themes, paths), merged over the defaults
 *  - aliases: array     alias => service id, to replace a bundle service
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(private readonly array $options = [])
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        if ($this->options['security'] ?? false) {
            yield new SecurityBundle();
        }
        yield new BlockbergBundle();
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/blockberg-symfony-tests/' . $this->configHash() . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/blockberg-symfony-tests/' . $this->configHash() . '/log';
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', array_replace_recursive([
            'secret' => 'test-secret',
            'test' => true,
            'form' => true,
            'csrf_protection' => $this->options['csrf'] ?? true,
            'http_method_override' => false,
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
        ], $this->options['framework'] ?? []));

        $container->extension('twig', array_replace_recursive(['strict_variables' => true], $this->options['twig'] ?? []));

        if ($this->options['security'] ?? false) {
            $container->extension('security', [
                'providers' => ['users' => ['memory' => ['users' => ['alice' => ['password' => 'secret', 'roles' => ['ROLE_USER']]]]]],
                'firewalls' => ['main' => ['lazy' => true, 'provider' => 'users']],
            ]);
        }

        $container->extension('blockberg', $this->options['blockberg'] ?? []);

        $services = $container->services();
        if ($this->options['csrf'] ?? true) {
            $services->set(TokenController::class)->autowire()->public()->tag('controller.service_arguments');
        }

        // The framework's default logger writes every debug line to stderr; tests that look at logs pass their own.
        if (!isset($this->options['services']['logger'])) {
            $services->set('logger', NullLogger::class)->public();
        }

        foreach ($this->options['services'] ?? [] as $id => $definition) {
            [$class, $args, $flags] = is_array($definition) ? $definition + [1 => [], 2 => []] : [$definition, [], []];
            $service = $services->set($id, $class)->public();
            if ($flags['autoconfigure'] ?? false) {
                $service->autoconfigure();
            }
            foreach ($flags['tags'] ?? [] as $tag) {
                $service->tag($tag);
            }
            if ($args !== []) {
                $service->args(array_map(
                    static fn (mixed $arg): mixed => is_string($arg) && str_starts_with($arg, '@') ? service(substr($arg, 1)) : $arg,
                    $args,
                ));
            }
        }
        // Public aliases: the test container only reaches services the compiler did not remove.
        $services->alias('test.form_factory', 'form.factory')->public();
        $services->alias('test.twig', 'twig')->public();
        $services->alias('test.request_stack', 'request_stack')->public();
        $services->alias('test.assets_runtime', 'blockberg.twig.editor_assets_runtime')->public();
        if ($this->options['csrf'] ?? true) {
            $services->alias('test.csrf', 'security.csrf.token_manager')->public();
        }

        foreach ($this->options['aliases'] ?? [] as $alias => $target) {
            $services->alias($alias, $target)->public();
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('test_csrf_token', '/_csrf-token')->controller(TokenController::class);

        if ($this->options['routes'] ?? true) {
            $routes->import(dirname(__DIR__) . '/config/routes.php');
        }
    }

    private function configHash(): string
    {
        return md5(serialize($this->options) . self::class);
    }
}
