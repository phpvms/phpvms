<?php

declare(strict_types=1);

/*
 * Labels and descriptions of the core settings, by group and setting name.
 * See App\Support\Settings\SettingDefinition::label().
 */
return [
    'general' => [
        'site_name' => [
            'label'       => 'Nome do site',
            'description' => 'O nome da companhia exibido no painel de administração e no site',
        ],
        'theme' => [
            'label'       => 'Tema atual',
            'description' => 'O tema ativo no momento',
        ],
        'start_date' => [
            'label'       => 'Data de início',
            'description' => 'A data em que sua VA começou',
        ],
        'admin_email' => [
            'label'       => 'Email do administrador',
            'description' => 'Email para onde são enviados avisos do sistema etc.',
        ],
        'check_prerelease_version' => [
            'label'       => 'Versões de pré-lançamento na verificação de versão',
            'description' => 'Incluir versões beta e outros pré-lançamentos ao verificar se há uma nova versão',
        ],
        'telemetry' => [
            'label'       => 'Enviar telemetria ao phpvms',
            'description' => 'Envia a versão do phpvms, a versão do PHP e o tipo e a versão do banco de dados, com um ID aleatório, após uma instalação, após cada atualização e cerca de duas vezes por mês. O nome da companhia aérea, o endereço web e o e-mail não são enviados.',
        ],
        'google_analytics_id' => [
            'label'       => 'ID de acompanhamento do Google Analytics',
            'description' => 'Informe seu ID de acompanhamento do Google Analytics',
        ],
        'record_user_ip' => [
            'label'       => 'Registrar endereço IP do usuário',
            'description' => 'Registra o endereço IP do usuário no registro/login',
        ],
        'invite_only_registrations' => [
            'label'       => 'Registro somente por convite',
            'description' => 'Se marcado, apenas usuários com convite podem se registrar',
        ],
        'disable_registrations' => [
            'label'       => 'Desativar registros',
            'description' => 'Se marcado, os registros são desativados e somente administradores podem adicionar pilotos',
        ],
        'auto_language_detection' => [
            'label'       => 'Detecção automática de idioma',
            'description' => 'Se marcado, o idioma do aplicativo é deduzido das preferências do navegador',
        ],
    ],
    'authentication' => [
        'two_factor_enabled' => [
            'label'       => 'Autenticação de dois fatores',
            'description' => 'Permite que os pilotos protejam a conta com um aplicativo autenticador e códigos de recuperação. Quando desativado, ninguém pode ativá-la, mas os pilotos que já a usam continuam tendo de informar um código',
        ],
        'passkeys_enabled' => [
            'label'       => 'Passkeys',
            'description' => 'Permite que os pilotos adicionem passkeys e entrem com elas. Requer HTTPS no domínio da APP_URL',
        ],
    ],
    'captcha' => [
        'enabled' => [
            'label'       => 'hCaptcha ativado',
            'description' => 'Se o hCaptcha está ativado',
        ],
        'site_key' => [
            'label'       => 'Chave do site do hCaptcha',
            'description' => 'Sua chave do site do hCaptcha',
        ],
        'secret_key' => [
            'label'       => 'Chave secreta do hCaptcha',
            'description' => 'Sua chave secreta do hCaptcha',
        ],
    ],
    'units' => [
        'currency' => [
            'label'       => 'Moeda',
            'description' => 'A moeda a ser usada',
        ],
        'distance' => [
            'label'       => 'Unidades de distância',
            'description' => 'A unidade de distância para exibição',
        ],
        'weight' => [
            'label'       => 'Unidades de peso',
            'description' => 'A unidade de peso para exibição',
        ],
        'speed' => [
            'label'       => 'Unidades de velocidade',
            'description' => 'A unidade de velocidade para exibição',
        ],
        'altitude' => [
            'label'       => 'Unidades de altitude',
            'description' => 'A unidade de altitude para exibição',
        ],
        'fuel' => [
            'label'       => 'Unidades de combustível',
            'description' => 'As unidades de combustível para exibição',
        ],
        'volume' => [
            'label'       => 'Unidades de volume',
            'description' => 'As unidades de volume para exibição',
        ],
        'temperature' => [
            'label'       => 'Unidades de temperatura',
            'description' => 'As unidades de temperatura',
        ],
    ],
    'livemap' => [
        'live_time' => [
            'label'       => 'Tempo de voo concluído',
            'description' => 'Por quanto tempo, em minutos, um voo permanece no mapa depois que deixa de estar em andamento',
        ],
        'idle_time' => [
            'label'       => 'Tempo de voo parado',
            'description' => 'Por quanto tempo, em minutos, um voo que não está se movendo permanece no mapa. Inclui um voo em pausa e um que fez prefile mas ainda não partiu',
        ],
        'center_coords' => [
            'label'       => 'Coordenadas do centro',
            'description' => 'Onde centralizar o mapa; informe como LAT,LON',
        ],
        'default_zoom' => [
            'label'       => 'Zoom padrão',
            'description' => 'Nível de zoom inicial do mapa',
        ],
        'update_interval' => [
            'label'       => 'Intervalo de atualização',
            'description' => 'Com que frequência o mapa ao vivo atualiza os dados',
        ],
    ],
    'map' => [
        'custom_style_api_key' => [
            'label'       => 'Chave API do estilo personalizado',
            'description' => 'Chave API aplicada às requisições de tiles da URL do estilo personalizado, caso exija uma',
        ],
    ],
    'airports' => [
        'auto_airport_lookup' => [
            'label'       => 'Consulta automática de aeroportos',
            'description' => 'Se um aeroporto não estiver cadastrado, tentar consultá-lo ao adicionar programações',
        ],
        'allow_unadded_airports' => [
            'label'       => 'Permitir aeroportos não cadastrados',
            'description' => 'Se um aeroporto não cadastrado for usado, ele é consultado e adicionado',
        ],
        'default_ground_handling_cost' => [
            'label'       => 'Custo padrão de ground handling',
            'description' => 'Se o custo de ground handling de um aeroporto não for informado, usar este valor por padrão',
        ],
        'default_jet_a_fuel_cost' => [
            'label'       => 'Custo padrão do combustível Jet A',
            'description' => 'Se o custo do combustível Jet A de um aeroporto não for informado, usar este valor por padrão',
        ],
        'default_100ll_fuel_cost' => [
            'label'       => 'Custo padrão do combustível 100LL',
            'description' => 'Se o custo do combustível 100LL de um aeroporto não for informado, usar este valor por padrão',
        ],
        'default_mogas_fuel_cost' => [
            'label'       => 'Custo padrão do combustível MOGAS',
            'description' => 'Se o custo do combustível MOGAS de um aeroporto não for informado, usar este valor por padrão',
        ],
    ],
    'bids' => [
        'disable_flight_on_bid' => [
            'label'       => 'Desativar voo ao reservar',
            'description' => 'Quando um voo é reservado, ninguém mais pode reservá-lo',
        ],
        'allow_multiple_bids' => [
            'label'       => 'Permitir várias reservas',
            'description' => 'Se alguém pode ou não reservar vários voos',
        ],
        'expire_time' => [
            'label'       => 'Prazo de expiração',
            'description' => 'Número de horas após o qual as reservas expiram',
        ],
    ],
    'tours' => [
        'max_in_progress' => [
            'label'       => 'Máximo de tours em andamento',
            'description' => 'Quantos tours um piloto pode ter em andamento ao mesmo tempo. 0 para ilimitado',
        ],
        'aircraft_hold_days' => [
            'label'       => 'Bloqueio de aeronave (dias)',
            'description' => 'Por quanto tempo um tour mantém a aeronave sem nenhuma atividade de perna. 0 para nunca expirar',
        ],
    ],
    'activity_feed' => [
        'remove_cancelled_pirep_entries' => [
            'label'       => 'Remover voos cancelados do feed',
            'description' => 'Quando um PIREP é cancelado, remover todas as suas entradas do feed de atividades',
        ],
        'public_permalinks' => [
            'label'       => 'Mostrar o feed de atividades a visitantes',
            'description' => 'Visitantes podem ver a atividade no perfil dos pilotos e abrir links de entradas. Reservas nunca são mostradas a visitantes',
        ],
        'guests_can_read_comments' => [
            'label'       => 'Mostrar comentários de PIREPs a visitantes',
            'description' => 'Visitantes podem ler os comentários de um PIREP. Somente pilotos podem publicar',
        ],
        'inbox_prune_days' => [
            'label'       => 'Manter notificações lidas (dias)',
            'description' => 'As notificações que um piloto já leu são excluídas da caixa de entrada após este número de dias. As não lidas são mantidas. 0 mantém as lidas para sempre',
        ],
    ],
    'flights' => [
        'default_load_factor' => [
            'label'       => 'Fator de ocupação',
            'description' => 'O fator de ocupação padrão de um voo, em porcentagem',
        ],
        'load_factor_variance' => [
            'label'       => 'Variação do fator de ocupação',
            'description' => 'Quanto o fator de ocupação pode variar por voo',
        ],
        'use_cargo_load_factor' => [
            'label'       => 'Fator de ocupação de carga diferente',
            'description' => 'Quando ativado, estes valores são usados para as tarifas de carga',
        ],
        'default_cargo_load_factor' => [
            'label'       => 'Fator de ocupação de carga',
            'description' => 'O fator de ocupação de carga padrão de um voo, em porcentagem',
        ],
        'cargo_load_factor_variance' => [
            'label'       => 'Variação do fator de ocupação de carga',
            'description' => 'Quanto o fator de ocupação de carga pode variar por voo',
        ],
    ],
    'operations' => [
        'restrict_aircraft_to_rank' => [
            'label'       => 'Restringir aeronaves por patente',
            'description' => 'Aeronaves restritas à patente do usuário',
        ],
        'restrict_aircraft_to_typerating' => [
            'label'       => 'Restringir aeronaves por habilitação de tipo',
            'description' => 'Aeronaves restritas às habilitações de tipo do usuário',
        ],
        'only_aircraft_at_dpt_airport' => [
            'label'       => 'Restringir aeronaves à partida',
            'description' => 'Permitir apenas aeronaves que estão no aeroporto de partida',
        ],
        'only_company_aircraft' => [
            'label'       => 'Permitir somente aeronaves da companhia',
            'description' => 'Se nenhuma subfrota for atribuída a um voo, apenas aeronaves da companhia serão usadas',
        ],
        'block_aircraft' => [
            'label'       => 'Bloquear aeronave enquanto em uso',
            'description' => 'Quando ativado, uma aeronave só pode estar em uma reserva ativa, um OFP do SimBrief e um voo/PIREP por vez',
        ],
        'advanced_fuel' => [
            'label'       => 'Cálculo avançado de combustível',
            'description' => 'Permite considerar o combustível remanescente nas despesas de combustível',
        ],
        'home_hubs_only' => [
            'label'       => 'Hubs como aeroporto local',
            'description' => 'Os pilotos só podem escolher hubs como aeroporto local',
        ],
        'only_flights_from_current' => [
            'label'       => 'Permitir somente voos do local atual',
            'description' => 'Permitir apenas voos a partir da localização atual do piloto',
        ],
        'only_show_flights_from_current' => [
            'label'       => 'Mostrar somente voos do local atual',
            'description' => 'Mostrar apenas voos a partir da localização atual do piloto',
        ],
        'hide_flights_outside_days' => [
            'label'       => 'Ocultar voos fora dos dias de operação',
            'description' => 'Ocultar e bloquear reservas de voos que não operam hoje (UTC)',
        ],
    ],
    'simbrief' => [
        'api_key' => [
            'label'       => 'Chave API do SimBrief',
            'description' => 'Sua chave API do SimBrief',
        ],
        'only_bids' => [
            'label'       => 'Permitir somente para reservas',
            'description' => 'Permitir criar briefings apenas para voos reservados',
        ],
        'expire_hours' => [
            'label'       => 'Prazo de expiração do SimBrief',
            'description' => 'Após quantas horas remover briefings não utilizados',
        ],
        'noncharter_pax_weight' => [
            'label'       => 'Peso do passageiro (não charter)',
            'description' => 'Peso do passageiro em voos não charter, sem bagagem (lbs)',
        ],
        'noncharter_baggage_weight' => [
            'label'       => 'Peso da bagagem (não charter)',
            'description' => 'Peso da bagagem por passageiro em voos não charter (lbs)',
        ],
        'charter_pax_weight' => [
            'label'       => 'Peso do passageiro (charter)',
            'description' => 'Peso do passageiro em voos charter, sem bagagem (lbs)',
        ],
        'charter_baggage_weight' => [
            'label'       => 'Peso da bagagem (charter)',
            'description' => 'Peso da bagagem por passageiro em voos charter (lbs)',
        ],
        'callsign' => [
            'label'       => 'Usar indicativo ATC',
            'description' => 'Usar a identificação do piloto como indicativo ATC no SimBrief',
        ],
        'name_private' => [
            'label'       => 'Usar nome abreviado nos OFPs',
            'description' => 'Usar o nome abreviado do usuário como nome do comandante no OFP do SimBrief',
        ],
        'use_standard_weights' => [
            'label'       => 'Usar somente os pesos do phpVMS',
            'description' => 'Quando ativado, apenas os pesos de passageiro e bagagem do phpVMS são usados (em vez das definições do airframe)',
        ],
        'use_custom_airframes' => [
            'label'       => 'Usar somente airframes personalizados',
            'description' => 'Quando ativado, apenas os airframes do phpVMS são listados no planejamento de voo (em vez da lista combinada)',
        ],
    ],
    'pireps' => [
        'disable_manual' => [
            'label'       => 'Desativar PIREPs manuais',
            'description' => 'Impedir que os pilotos enviem PIREPs pelo site',
        ],
        'duplicate_check_time' => [
            'label'       => 'Verificação de PIREP duplicado',
            'description' => 'O período, em minutos, para verificar se há um PIREP duplicado',
        ],
        'tombstone_time' => [
            'label'       => 'Tempo de descarte',
            'description' => 'Por quanto tempo, em horas, um PIREP em andamento que parou de reportar sobrevive antes de ser cancelado. Defina como 0 para nunca cancelar um PIREP por idade',
        ],
        'delete_cancelled_hours' => [
            'label'       => 'Excluir PIREPs cancelados',
            'description' => 'O tempo, em horas, para excluir um PIREP cancelado. Defina como 0 para mantê-los',
        ],
        'delete_rejected_hours' => [
            'label'       => 'Excluir PIREPs rejeitados',
            'description' => 'O tempo, em horas, para excluir um PIREP rejeitado. Defina como 0 para mantê-los',
        ],
        'handle_diversion' => [
            'label'       => 'Tratar desvio de PIREP',
            'description' => 'Tratar desvios automaticamente (mover os recursos e criar um voo de reposicionamento)',
        ],
        'auto_accept_flagged' => [
            'label'       => 'Aceitar automaticamente PIREPs sinalizados',
            'description' => 'Aceita automaticamente um PIREP sinalizado para revisão, se o piloto ou a patente permitir. Ele continua sinalizado',
        ],
    ],
    'pilots' => [
        'id_length' => [
            'label'       => 'Tamanho do Id do piloto',
            'description' => 'O tamanho do Id de um piloto',
        ],
        'id_code' => [
            'label'       => 'Código do Id do piloto',
            'description' => 'Código ICAO fixo para os ids de piloto',
        ],
        'id_range_enabled' => [
            'label'       => 'Ativar faixa de ids de piloto',
            'description' => 'Restringe os novos ids de piloto a uma faixa numérica',
        ],
        'id_range_start' => [
            'label'       => 'Número inicial da faixa',
            'description' => 'O menor id de piloto a atribuir quando a faixa está ativada',
        ],
        'id_range_end' => [
            'label'       => 'Número final da faixa',
            'description' => 'O maior id de piloto a atribuir quando a faixa está ativada',
        ],
        'id_fill_gaps' => [
            'label'       => 'Preencher lacunas nos ids de piloto',
            'description' => 'Atribuir o menor id de piloto disponível em vez de sempre incrementar o maior',
        ],
        'id_reuse_deleted' => [
            'label'       => 'Reutilizar ids de piloto (de usuários excluídos)',
            'description' => 'Permitir que o id de um piloto excluído seja atribuído a um novo piloto',
        ],
        'auto_accept' => [
            'label'       => 'Aceitar novos pilotos automaticamente',
            'description' => 'Aceitar automaticamente um piloto quando ele se registrar',
        ],
        'auto_leave_days' => [
            'label'       => 'Dias até o piloto entrar EM LICENÇA',
            'description' => 'Colocar um piloto automaticamente EM LICENÇA após N dias sem atividade',
        ],
        'hide_inactive' => [
            'label'       => 'Ocultar pilotos inativos',
            'description' => 'Não mostrar pilotos inativos na área pública',
        ],
        'restrict_to_company' => [
            'label'       => 'Restringir os voos à companhia',
            'description' => 'Restringe os voos à companhia aérea do usuário',
        ],
        'allow_transfer_hours' => [
            'label'       => 'Permitir transferência de horas',
            'description' => 'Permitir informar horas transferidas na página de registro, exibidas na página de perfil',
        ],
        'count_transfer_hours' => [
            'label'       => 'Contar horas transferidas nos cálculos',
            'description' => 'Contar as horas transferidas em cálculos, como patentes e total de horas',
        ],
    ],
    'notifications' => [
        'discord_public_route' => [
            'label'       => 'Rota pública do Discord',
            'description' => 'Para onde as notificações públicas são enviadas: uma URL de webhook do Discord ou um ID de canal para publicar pelo seu bot (um ID de canal requer que DISCORD_BOT_TOKEN esteja definido)',
        ],
        'discord_private_route' => [
            'label'       => 'Rota privada do Discord',
            'description' => 'Para onde as notificações privadas (da equipe) são enviadas: uma URL de webhook do Discord ou um ID de canal para publicar pelo seu bot (um ID de canal requer que DISCORD_BOT_TOKEN esteja definido)',
        ],
        'discord_color_success' => [
            'label'       => 'Cor do Discord: sucesso',
            'description' => 'Mensagens de PIREPs enviados, prêmios, mudanças de rank, tours concluídos, finanças mensais, notícias e novos usuários',
        ],
        'discord_color_warning' => [
            'label'       => 'Cor do Discord: em andamento',
            'description' => 'Mensagens de atualizações normais do status do voo',
        ],
        'discord_color_error' => [
            'label'       => 'Cor do Discord: problema',
            'description' => 'Mensagens de desvios, cancelamentos, pausas e emergências',
        ],
        'discord_pirep_status' => [
            'label'       => 'Mensagens de PIREP no Discord (público)',
            'description' => 'Mensagens de status do PIREP (apenas os eventos principais são enviados)',
        ],
        'mail_pirep_admin' => [
            'label'       => 'PIREP enviado (admin)',
            'description' => 'Emails de PIREP enviado mandados aos administradores',
        ],
        'mail_pirep_user_ack' => [
            'label'       => 'PIREP aceito (piloto)',
            'description' => 'Emails de PIREP aceito mandados aos pilotos',
        ],
        'mail_pirep_user_rej' => [
            'label'       => 'PIREP rejeitado (piloto)',
            'description' => 'Emails de PIREP rejeitado mandados aos pilotos',
        ],
        'mail_news' => [
            'label'       => 'Emails de notícias',
            'description' => 'Emails de notícias enviados a todos os membros',
        ],
        'discord_award_awarded' => [
            'label'       => 'Mensagem de prêmio no Discord (público)',
            'description' => 'Enviar uma notificação no Discord quando um usuário receber um prêmio',
        ],
        'discord_user_rank_changed' => [
            'label'       => 'Mudança de patente no Discord (público)',
            'description' => 'Enviar uma notificação no Discord quando a patente de um usuário mudar',
        ],
        'discord_pirep_diverted' => [
            'label'       => 'PIREP alternado no Discord (público)',
            'description' => 'Enviar uma notificação no Discord quando um PIREP for alternado',
        ],
        'discord_pirep_filed' => [
            'label'       => 'Mensagem de PIREP enviado no Discord (público)',
            'description' => 'Enviar uma notificação no Discord quando um PIREP for enviado',
        ],
        'discord_tour_completed' => [
            'label'       => 'Tour concluído no Discord (público)',
            'description' => 'Enviar uma notificação no Discord quando um piloto concluir um tour',
        ],
        'discord_news' => [
            'label'       => 'Notícias no Discord (público)',
            'description' => 'Enviar uma notificação no Discord quando uma notícia pública for anunciada',
        ],
        'discord_user_registered' => [
            'label'       => 'Novo usuário no Discord (privado)',
            'description' => 'Enviar uma notificação no Discord ao canal da equipe quando um novo usuário se registrar e verificar o e-mail',
        ],
        'discord_monthly_finances' => [
            'label'       => 'Finanças mensais no Discord (privado)',
            'description' => 'No dia 1º de cada mês, enviar ao canal da equipe as receitas, despesas e o resultado de cada companhia no mês anterior',
        ],
    ],
    'fares' => [
        'auto_price' => [
            'label'       => 'Precificação automática de tarifas',
            'description' => 'Calcular os preços das tarifas do PIREP a partir da distância, categoria de assento e tipo de companhia, em vez de usar os preços configurados em tarifa/subfrota/voo',
        ],
        'low_cost_multiplier' => [
            'label'       => 'Multiplicador de companhia de baixo custo',
            'description' => 'Multiplicador aplicado ao preço automático da tarifa quando a companhia do PIREP é marcada como de baixo custo',
        ],
    ],
    'cron' => [
        'random_id' => [
            'label'       => 'ID aleatório do cron',
            'description' => '',
        ],
    ],
    'registry' => [
        'va_global_id' => [
            'label'       => 'ID global da VA',
            'description' => '',
        ],
        'public_key' => [
            'label'       => 'Chave pública do registro',
            'description' => '',
        ],
    ],
    'branding' => [
        'brand_color' => [
            'label'       => 'Cor da marca',
            'description' => '',
        ],
    ],
    'errors' => [
        'bid_expiry_negative' => 'A expiração da reserva não pode ser negativa.',
    ],
];
