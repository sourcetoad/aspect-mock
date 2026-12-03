<?php
namespace AspectMock;

use AspectMock\Core\Registry;
use AspectMock\Intercept\BeforeMockTransformer;
use Go\Core\AspectContainer;
use Go\Core\AspectKernel;
use Go\Instrument\ClassLoading\CachePathManager;
use Go\Instrument\ClassLoading\SourceTransformingLoader;
use Go\Instrument\Transformer\FilterInjectorTransformer;
use Go\Instrument\Transformer\MagicConstantTransformer;
use Symfony\Component\Finder\Finder;

require_once __DIR__ . '/Core/Registry.php';

class Kernel extends AspectKernel
{
    public function init(array $options = []): void
    {
        if (!isset($options['excludePaths'])) {
            $options['excludePaths'] = [];
        } elseif (!is_array($options['excludePaths'])) {
            $options['excludePaths'] = [ $options['excludePaths'] ];
        }
        $options['debug'] = true;
        $options['excludePaths'][] = __DIR__;

        parent::init($options);
    }

    protected function configureAop(AspectContainer $container): void
    {
        Registry::setMocker(new Core\Mocker);
    }

    /**
     * Scans a directory provided and includes all PHP files from it.
     * All files will be parsed and aspects will be added.
     *
     * @param $dir
     */
    public function loadPhpFiles($dir)
    {
        $files = Finder::create()->files()->name('*.php')->in($dir);
        foreach ($files as $file) {
            $this->loadFile($file->getRealpath());
        }

    }

    /**
     * Includes file and injects aspect pointcuts into int
     *
     * @param $file
     */
    public function loadFile($file)
    {
        include FilterInjectorTransformer::rewrite($file);
    }

    /**
     * Replaces goaop's weaving with the mock hook injection; AspectMock registers no aspects.
     */
    protected function registerTransformerServices(AspectContainer $container): void
    {
        $container->addLazyService(
            FilterInjectorTransformer::class,
            function (AspectContainer $container): FilterInjectorTransformer {
                SourceTransformingLoader::ensureRegistered($container);

                return new FilterInjectorTransformer(
                    $this,
                    SourceTransformingLoader::getId(),
                    $container->getService(CachePathManager::class),
                );
            },
        );
        $container->addLazyService(
            MagicConstantTransformer::class,
            fn(): MagicConstantTransformer => new MagicConstantTransformer($this),
        );
        $container->addLazyService(
            BeforeMockTransformer::class,
            fn(): BeforeMockTransformer => new BeforeMockTransformer($this),
        );
    }
}

require __DIR__ . '/Intercept/before_mock.php';