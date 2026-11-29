<?php

require_once __DIR__ . '/../../kore/Seeder.php';
require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../helpers/SwordHelper.php';

/**
 * Seeder idempotente do Portal SWORD-BH.
 * Popula usuario administrador padrao, categorias de blog, o 1o Encontro (13/12/2026)
 * com as 6 mesas reais e uma galeria + noticias iniciais.
 */
class SwordSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = $this->seedAdminUser();
        $categoryIds = $this->seedBlogCategories();
        $eventId = $this->seedFirstEvent();

        if ($eventId > 0)
        {
            $this->seedEventTables($eventId);
            $this->seedEventGallery($eventId);
        }

        $this->seedInitialPosts($adminId, $categoryIds);
    }

    /**
     * Garante a existencia do usuario administrador inicial sem sobrescrever alteracoes manuais posteriores.
     */
    private function seedAdminUser(): int
    {
        $stmt = Model::query("SELECT id FROM users WHERE username = ? LIMIT 1", ['admin']);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing)
        {
            echo "  -> Usuario admin ja existente mantido (id {$existing['id']}).\n";
            return (int) $existing['id'];
        }

        $passwordHash = password_hash('admin123', PASSWORD_BCRYPT);
        Model::query(
            "INSERT INTO users (name, username, email, password, role, active) VALUES (?, ?, ?, ?, 'admin', 1)",
            ['Administrador SWORD-BH', 'admin', 'swordbh2026@gmail.com', $passwordHash]
        );

        $id = (int) Model::getPdo()->lastInsertId();
        echo "  -> Usuario admin criado: [admin / admin123]\n";
        return $id;
    }

    /**
     * Popula as categorias iniciais do blog.
     */
    private function seedBlogCategories(): array
    {
        $categories = [
            'Notícias da Associação',
            'Eventos',
            'Artigos sobre RPG',
            'Novidades',
        ];

        $ids = [];
        foreach ($categories as $name)
        {
            $slug = SwordHelper::slugify($name);
            $stmt = Model::query("SELECT id FROM blog_categories WHERE slug = ? LIMIT 1", [$slug]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row)
            {
                $ids[$slug] = (int) $row['id'];
            }
            else
            {
                Model::query(
                    "INSERT INTO blog_categories (name, slug) VALUES (?, ?)",
                    [$name, $slug]
                );
                $ids[$slug] = (int) Model::getPdo()->lastInsertId();
            }
        }

        echo "  -> Categorias de blog garantidas (" . count($ids) . ").\n";
        return $ids;
    }

    /**
     * Cria ou recupera o 1o Encontro de Jogadores da RPG BH (13/12/2026 - Bar Badalo).
     */
    private function seedFirstEvent(): int
    {
        $slug = '1-encontro-de-jogadores-da-rpg-bh';
        $stmt = Model::query("SELECT id FROM events WHERE slug = ? LIMIT 1", [$slug]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing)
        {
            echo "  -> Evento 13/12/2026 ja cadastrado (id {$existing['id']}).\n";
            return (int) $existing['id'];
        }

        $description = 'O 1º Encontro de Jogadores da RPG BH, organizado pela SWORD-BH, acontecerá no dia 13 de dezembro de 2026, num domingo, a partir das 14 horas, no bar Badalo, no Santa Tereza.';
        $rulesText = "Todas as vagas devem ser acessíveis para iniciantes. O início das mesas será às 14h, com término previsto para as 18h. Mestres e oficineiros devem chegar até as 13h30 (o Badalo abre ao meio-dia). Limite de até 6 pessoas por mesa, já contando com o mestre.";

        Model::query(
            "INSERT INTO events
                (title, slug, event_date, start_time, end_time, master_arrival_time, venue_name, venue_address, venue_cep, city_state, is_free, description, rules_text, flyer_url, max_table_seats, max_player_slots, status, stage)
             VALUES
                (?, ?, '2026-12-13', '14:00', '18:00', '13:30', ?, ?, '31010-230', 'Belo Horizonte - MG', 1, ?, ?, ?, 6, 5, 'publicado', 'inscricoes_abertas')",
            [
                '1º ENCONTRO DE JOGADORES DA RPG BH',
                $slug,
                'Bar Badalo',
                'Praça Duque de Caxias, 322 - Santa Tereza',
                $description,
                $rulesText,
                null,
            ]
        );

        $eventId = (int) Model::getPdo()->lastInsertId();
        echo "  -> Evento real 13/12/2026 criado (id {$eventId}).\n";
        return $eventId;
    }

    /**
     * Popula as 6 mesas reais com sinopse original (formulario de mestres) e sinopse final (formulario de jogadores).
     */
    private function seedEventTables(int $eventId): void
    {
        $stmtCount = Model::query("SELECT COUNT(*) FROM event_tables WHERE event_id = ?", [$eventId]);
        if ((int) $stmtCount->fetchColumn() > 0)
        {
            echo "  -> Mesas do evento 13/12/2026 ja existem; mantendo atuais.\n";
            return;
        }

        $tables = [
            [
                'display_order' => 1,
                'master_name' => 'Jorge Conrado',
                'master_whatsapp' => '31 98886-5874',
                'game_title' => 'CALL OF CTHULHU 5.6 EDIÇÃO (RPG)',
                'game_category' => 'RPG',
                'target_audience_type' => 'outro',
                'target_audience_label' => 'Maiores de idade',
                'original_synopsis' => 'A Polícia Federal envia uma segunda equipe para investigar crimes na Fazenda do Sombrão, em Itanhenhé/MG, para investigar o desaparecimento de integrantes do MST e da própria primeira equipe enviada.',
                'final_synopsis' => 'A Polícia Federal envia uma segunda equipe para investigar crimes na Fazenda do Sombrão, em Itanhenhé/MG, para investigar o desaparecimento de integrantes do MST e da própria primeira equipe enviada.',
                'image_url' => null,
                'player_slots' => 5,
            ],
            [
                'display_order' => 2,
                'master_name' => 'Henrique Carvalho',
                'master_whatsapp' => '31997761253',
                'game_title' => 'DELTA GREEN (RPG)',
                'game_category' => 'RPG',
                'target_audience_type' => 'nenhum',
                'target_audience_label' => null,
                'original_synopsis' => "Anomalias sobrenaturais de inúmeros tipos permeiam e ameaçam nosso mundo e nossa realidade. A organização secreta chamada Fundação SCP trabalha nas sombras, em segredo de todo o mundo, para conter, compreender, e quando necessário, neutralizar estas anomalias.\nRecentemente uma anomalia de proporções nunca antes vistas surgiu próximo da fronteira entre EUA e México. A Instalação 13 foi uma instalação planejada pela Fundação nos anos 60 mas nunca saiu do papel. No entanto alguns dias atrás, a instalação foi encontrada, abandonada e construída no exterior como fora no antigo plano. Uma equipe de agentes Fundação foi enviada para investigar o interior da instalação e nunca voltou. Uma nova equipe será enviada, agora mais bem preparada, munida de algumas informações e melhor equipamento, com o propósito de finalmente solucionar o mistério desta anomalia de proporções nunca antes vistas.",
                'final_synopsis' => 'Anomalias sobrenaturais de inúmeros tipos permeiam e ameaçam nosso mundo e nossa realidade. A organização secreta chamada Fundação SCP trabalha nas sombras, em segredo de todo o mundo, para conter, compreender, e quando necessário, neutralizar estas anomalias. Recentemente uma anomalia de proporções nunca antes vistas surgiu próximo da fronteira entre EUA e México. A Instalação 13 foi uma instalação planejada pela Fundação nos anos 60 mas nunca saiu do papel. No entanto alguns dias atrás, a instalação foi encontrada, abandonada e construída no exterior como fora no antigo plano. Uma equipe de agentes Fundação foi enviada para investigar o interior da instalação e nunca voltou. Uma nova equipe será enviada, agora mais bem preparada, munida de algumas informações e melhor equipamento, com o propósito de finalmente solucionar o mistério desta anomalia de proporções nunca antes vistas.',
                'image_url' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS-QhUe6WvEwuZPPrfa3evBakH8ozw0CTGPd-GsV8xxOg&s=10',
                'player_slots' => 5,
            ],
            [
                'display_order' => 3,
                'master_name' => 'Yannick Yoran',
                'master_whatsapp' => '31 99262-0873',
                'game_title' => 'DUNGEONS & DRAGONS ORIGINAL (0E) (RPG)',
                'game_category' => 'RPG',
                'target_audience_type' => 'nenhum',
                'target_audience_label' => null,
                'original_synopsis' => 'Os aventureiros tentarão a sorte em busca da fortuna no bizarro submundo do "Furúnculo de Mil Nomes".',
                'final_synopsis' => 'Os aventureiros da Cidade do Ocaso tentarão a sorte em busca de fortuna lá no submundo sob o antigo castelo, no interior do bizarro Furúnculo de Mil Nomes.',
                'image_url' => 'https://landofnod.blog/wp-content/uploads/2015/04/be031-aubrey2bbeardsley2b-2bdesign-for-a-frontispiece-to-virgilius-the-sorcerer.jpg',
                'player_slots' => 5,
            ],
            [
                'display_order' => 4,
                'master_name' => 'Arthur Cardoso',
                'master_whatsapp' => '31992034685',
                'game_title' => 'TARTARUGAS NINJAS 3D&T (RPG)',
                'game_category' => 'RPG',
                'target_audience_type' => 'lgbtqiapn',
                'target_audience_label' => 'Mesa destinada principalmente ao público LGBTQIAPN+',
                'original_synopsis' => 'Era só mais um dia normal no esgoto, rolando um treino de Ninjutsu, comendo pizza no café da manhã e vendo desenho dos anos 80 na TV. Até que o Mestre Splinter nos chamou, com o olhar sério e a voz grave, de um sábio samurai, para a mais perigosa das missões: FAZER AS COMPRAS DO MÊS!!!',
                'final_synopsis' => 'Era só mais um dia normal no esgoto, rolando um treino de Ninjutsu, comendo pizza no café da manhã e vendo desenho dos anos 80 na TV. Até que o Mestre Splinter nos chamou, com o olhar sério e a voz grave, de um sábio samurai, para a mais perigosa das missões: FAZER AS COMPRAS DO MÊS!!!',
                'image_url' => 'https://drive.google.com/file/d/1M-e2MYWL0SuKdfuP762z_utQmQG4wEzw/view?usp=drivesdk',
                'player_slots' => 5,
            ],
            [
                'display_order' => 5,
                'master_name' => 'Yuri Alves',
                'master_whatsapp' => '31982288536',
                'game_title' => 'LOBISOMEM: O APOCALIPSE (RPG)',
                'game_category' => 'RPG',
                'target_audience_type' => 'outro',
                'target_audience_label' => 'Classificação indicativa: 14 anos',
                'original_synopsis' => "O Primeiro Uivo\n\nLobisomem: O Apocalipse \n\nVocê já sentiu que não pertence completamente ao mundo dos humanos? Já ouviu um chamado que ninguém mais parece escutar?\n\nAlgo está despertando dentro de vocês. Uma força selvagem, antiga e impossível de controlar. Na noite em que suas vidas mudam para sempre, vocês descobrirão que monstros existem, espíritos caminham entre nós e que a humanidade é apenas uma pequena parte de um mundo muito maior.\n\nVocês são Garou. Filhos de Gaia. E acabam de dar seus primeiros passos em uma guerra que existe desde o princípio dos tempos.\n\nMas antes de enfrentar o Apocalipse, terão que descobrir uma coisa: o que significa ser um lobisomem?\n\nSua primeira transformação está próxima. Você está preparado para uivar?",
                'final_synopsis' => 'Você já sentiu que não pertence completamente ao mundo dos humanos? Já ouviu um chamado que ninguém mais parece escutar? Algo está despertando dentro de vocês. Uma força selvagem, antiga e impossível de controlar. Na noite em que suas vidas mudam para sempre, vocês descobrirão que monstros existem, espíritos caminham entre nós e que a humanidade é apenas uma pequena parte de um mundo muito maior. Vocês são Garou. Filhos de Gaia. E acabam de dar seus primeiros passos em uma guerra que existe desde o princípio dos tempos. Mas antes de enfrentar o Apocalipse, terão que descobrir uma coisa: o que significa ser um lobisomem? Sua primeira transformação está próxima. Você está preparado para uivar?',
                'image_url' => 'https://chatgpt.com/s/m_6afc688103288191a786e863dd4106e5',
                'player_slots' => 5,
            ],
            [
                'display_order' => 6,
                'master_name' => 'José Ignacio',
                'master_whatsapp' => '32 99813-5685',
                'game_title' => 'SHADOW OF THE DEMON LORD (RPG)',
                'game_category' => 'RPG',
                'target_audience_type' => 'outro',
                'target_audience_label' => 'Mesa destinada ao público adulto',
                'original_synopsis' => 'Numa pacata vila o solstício de inverno se aproxima mas uma velha lenda de uma criatura que rouba crianças ganha forças e pode acabar com a felicidade do festival local. Isso a menos que um grupo de aventureiros viajantes intervenha. Nesta One Shot de Shadow of the Demon Lord enfrente a escuridão que surge na forma mais natalina possível.',
                'final_synopsis' => 'Numa pacata vila o solstício de inverno se aproxima mas uma velha lenda de uma criatura que rouba crianças ganha forças e pode acabar com a felicidade do festival local. Isso a menos que um grupo de aventureiros viajantes intervenha. Nesta One Shot de Shadow of the Demon Lord enfrente a escuridão que surge na forma mais natalina possível.',
                'image_url' => 'https://pin.it/2mljQ3U4A',
                'player_slots' => 5,
            ],
        ];

        foreach ($tables as $t)
        {
            $token = bin2hex(random_bytes(32));
            $zapNorm = SwordHelper::normalizeWhatsapp($t['master_whatsapp']);

            Model::query(
                "INSERT INTO event_tables
                    (event_id, display_order, master_name, master_whatsapp, master_whatsapp_normalized, master_token, game_title, game_category, target_audience_type, target_audience_label, original_synopsis, final_synopsis, image_url, player_slots, status)
                 VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aprovada')",
                [
                    $eventId,
                    $t['display_order'],
                    $t['master_name'],
                    $t['master_whatsapp'],
                    $zapNorm,
                    $token,
                    $t['game_title'],
                    $t['game_category'],
                    $t['target_audience_type'],
                    $t['target_audience_label'],
                    $t['original_synopsis'],
                    $t['final_synopsis'],
                    $t['image_url'],
                    $t['player_slots'],
                ]
            );
        }

        echo "  -> 6 mesas reais cadastradas para o evento 13/12/2026.\n";
    }

    /**
     * Garante a galeria vinculada ao evento inicial.
     */
    private function seedEventGallery(int $eventId): void
    {
        $stmt = Model::query("SELECT id FROM galleries WHERE event_id = ? LIMIT 1", [$eventId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC))
        {
            return;
        }

        Model::query(
            "INSERT INTO galleries (title, event_id, gallery_type, description) VALUES (?, ?, 'evento', ?)",
            [
                '1º Encontro de Jogadores da RPG BH',
                $eventId,
                'Registros do primeiro encontro oficial organizado pela SWORD-BH no Bar Badalo.',
            ]
        );
        echo "  -> Galeria vinculada ao evento criada.\n";
    }

    /**
     * Popula noticias iniciais caso nao existam publicacoes ainda.
     */
    private function seedInitialPosts(int $adminId, array $categoryIds): void
    {
        $stmtCount = Model::query("SELECT COUNT(*) FROM blog_posts");
        if ((int) $stmtCount->fetchColumn() > 0)
        {
            return;
        }

        $posts = [
            [
                'title' => '1º Encontro de Jogadores da RPG BH acontece em 13 de dezembro no Bar Badalo',
                'summary' => 'Evento gratuito no Santa Tereza reúne 6 mesas abertas para iniciantes e veteranos das 14h às 18h.',
                'content' => "A SWORD-BH convida toda a comunidade para o 1º Encontro de Jogadores da RPG BH no dia 13 de dezembro de 2026 (domingo), das 14h às 18h, no Bar Badalo (Praça Duque de Caxias, 322, Santa Tereza).\n\nTodas as mesas têm vagas acessíveis para iniciantes, passando por terror investigativo, old-school dungeon crawl, comédia de ação e horror urbano. Confira as sinopses na página do evento e garanta sua inscrição!",
                'categories' => ['noticias-da-associacao', 'eventos'],
            ],
            [
                'title' => 'Como funciona a inscrição de mestres e jogadores nos encontros da SWORD-BH',
                'summary' => 'Entenda as duas etapas do processo: envio e curadoria das mesas, seguido da abertura de vagas para jogadores.',
                'content' => "Nossos encontros são organizados em duas etapas principais. Primeiro abrimos o chamado para mestres e oficineiros proporem suas mesas, definindo sistema, sinopse, público específico e quantidade de vagas.\n\nApós a curadoria da organização, liberamos a etapa de inscrição para jogadores, com opção titular e lista de reserva. Assim garantimos mesas equilibradas e acolhedoras para quem chega pela primeira vez!",
                'categories' => ['artigos-sobre-rpg', 'novidades'],
            ],
        ];

        $now = SwordHelper::now();
        foreach ($posts as $p)
        {
            $slug = SwordHelper::slugify($p['title']);
            Model::query(
                "INSERT INTO blog_posts (title, slug, summary, content, views_count, status, author_id, published_at)
                 VALUES (?, ?, ?, ?, 0, 'publicado', ?, ?)",
                [$p['title'], $slug, $p['summary'], $p['content'], $adminId, $now]
            );
            $postId = (int) Model::getPdo()->lastInsertId();

            foreach ($p['categories'] as $catSlug)
            {
                if (isset($categoryIds[$catSlug]))
                {
                    Model::query(
                        "INSERT INTO blog_post_categories (post_id, category_id) VALUES (?, ?)",
                        [$postId, $categoryIds[$catSlug]]
                    );
                }
            }
        }

        echo "  -> Noticias iniciais publicadas no blog.\n";
    }
}
