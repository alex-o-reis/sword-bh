<?php
require_once __DIR__ . '/environment.php';
$version = 'v=' . KORE_VERSION;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#081824">
    <title>SWORD-BH | Associação Municipal de RPG de BH</title>
    <link rel="icon" href="favicon.ico" type="image/x-icon">

    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Identidade Visual SWORD-BH (mockup3 + complementos) -->
    <link rel="stylesheet" href="app/assets/css/style.css?<?=$version?>">
    <link rel="stylesheet" href="app/assets/css/fantasia.css?<?=$version?>">
    <link rel="stylesheet" href="app/assets/css/sword-app.css?<?=$version?>">
</head>
<body>
    <div class="conteudo-principal">
        <!-- Template carregado dinamicamente -->
    </div>

    <!-- Scripts Core Vendors -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Kore Framework (kore/) -->
    <script src="kore/js/kore.js?<?=$version?>"></script>
    <script src="kore/js/cookies.js?<?=$version?>"></script>
    <script src="kore/js/Style.js?<?=$version?>"></script>
    <script src="kore/renderers/base-renderer.js?<?=$version?>"></script>
    <script src="kore/renderers/bootstrap.js?<?=$version?>"></script>
    <script src="kore/js/ui.js?<?=$version?>"></script>
    <script src="kore/js/smartbox.js?<?=$version?>"></script>
    <script src="kore/js/model.js?<?=$version?>"></script>
    <script src="kore/js/controller.js?<?=$version?>"></script>
    <script src="kore/js/view.js?<?=$version?>"></script>
    <script src="kore/js/template.js?<?=$version?>"></script>
    <script src="kore/js/router.js?<?=$version?>"></script>

    <!-- Configuracao do Usuario (app/config.js) e Ambiente -->
    <script src="app/config.js?<?=$version?>"></script>
    <script>
        window.KoreEnv = <?=json_encode([
            'API_URL' => KORE_API_URL,
            'TENANT_MODE' => TENANT_MODE,
            'TENANT_NAME' => TENANT_NAME,
            'IS_TENANT_SUBDOMAIN' => IS_TENANT_SUBDOMAIN,
            'TENANT_OVERRIDE' => TENANT_OVERRIDE,
            'IS_LOCAL' => IS_LOCAL,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)?>;
        if (typeof KoreConfig !== 'undefined')
        {
            KoreConfig.API_URL = window.KoreEnv.API_URL;
            KoreConfig.TENANT = window.KoreEnv.TENANT_NAME;
            KoreConfig.TENANT_MODE = window.KoreEnv.TENANT_MODE;
        }
    </script>

    <!-- Auto-inclusao de arquivos da aplicacao (app/) -->
    <?php
    /**
     * Inclui recursivamente todos os scripts JS do userspace em app/.
     */
    function includeUserScripts($dir, $version)
    {
        if (!is_dir($dir))
        {
            return;
        }
        $files = scandir($dir);
        foreach ($files as $file)
        {
            if ($file === '.' || $file === '..')
            {
                continue;
            }
            $path = $dir . '/' . $file;
            if (is_dir($path))
            {
                includeUserScripts($path, $version);
            }
            elseif (pathinfo($path, PATHINFO_EXTENSION) === 'js')
            {
                $relative = str_replace('\\', '/', $path);
                echo "<script src=\"$relative?$version\"></script>\n";
            }
        }
    }
    includeUserScripts('app/renderers', $version);
    includeUserScripts('app/models', $version);
    includeUserScripts('app/controllers', $version);
    includeUserScripts('app/views', $version);
    ?>

    <script>
        jQuery(document).ready(function()
        {
            let templateLoader = new Template();
            templateLoader.getTemplate('main', 'templates/sword-taverna/template.html?<?=$version?>', function(html)
            {
                jQuery('.conteudo-principal').html(html);

                // Fecha o menu offcanvas mobile quando o usuario clica em um link
                jQuery(document).on('click', '#mobileLinks a', function()
                {
                    let navEl = document.getElementById('mobileNav');
                    let offcanvas = navEl ? bootstrap.Offcanvas.getInstance(navEl) : null;
                    if (offcanvas)
                    {
                        offcanvas.hide();
                    }
                });

                // Guard de rotas administrativas: exige token Bearer e restringe gestao de usuarios ao perfil admin
                router.beforeEach(function(ctx)
                {
                    let seg = (ctx.segments && ctx.segments[0]) ? ctx.segments[0].toLowerCase() : '';
                    if (seg === 'admin' || seg.startsWith('admin-'))
                    {
                        if (seg === 'admin-login')
                        {
                            return true;
                        }
                        if (!SwordApi.isAuthenticated())
                        {
                            return '#/login';
                        }
                        if (seg === 'admin-usuarios' && !SwordApi.isAdmin())
                        {
                            SwordApi.toast('Acesso restrito ao administrador geral.', 'warning');
                            return '#/admin';
                        }
                    }
                    return true;
                });

                // Destaca item ativo na barra de navegacao superior e sobe a rolagem ao trocar de tela
                router.afterEach(function(ctx)
                {
                    let seg = (ctx.segments && ctx.segments[0]) ? ctx.segments[0].toLowerCase() : 'inicio';
                    let navTarget = '#/inicio';

                    if (seg === 'eventos' || seg === 'evento' || seg === 'cadastrar-mesa' || seg === 'inscricao')
                    {
                        navTarget = '#/eventos';
                    }
                    else if (seg === 'blog' || seg === 'noticia')
                    {
                        navTarget = '#/blog';
                    }
                    else if (seg === 'galerias' || seg === 'galeria')
                    {
                        navTarget = '#/galerias';
                    }
                    else if (seg === 'enviar-fotos')
                    {
                        navTarget = '#/enviar-fotos';
                    }
                    else if (seg === 'admin' || seg.startsWith('admin-') || seg === 'login')
                    {
                        navTarget = '#/admin';
                    }

                    jQuery('#mainNav a').removeClass('active').filter('[href="' + navTarget + '"]').addClass('active');
                    window.scrollTo({ top: 0, behavior: 'instant' });
                });

                router.init(KoreConfig.ROUTES, KoreConfig.MENU);
            });
        });
    </script>
</body>
</html>
