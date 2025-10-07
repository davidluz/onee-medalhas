<?php
/**
 * Strings em português (Brasil) para o plugin de medalhas ONEE.
 *
 * @package   local_onee_medalhas
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'ONEE - Medalhas e Menção Honrosa';
$string['navtitle'] = 'Medalhas e Ranking (ONEE)';

// Formulários.
$string['form_gradeitems'] = 'Itens com nota (Livro de Notas)';
$string['form_cmids'] = 'Atividades sem nota (com conclusão)';
$string['form_normalize'] = 'Normalizar notas a 100%';
$string['form_pointforcompletion'] = 'Pontos por atividade concluída sem nota';
$string['btn_calculate'] = 'Calcular agora';
$string['serieshortname'] = 'Shortname do campo de perfil: Série/Ano';
$string['serieshortname_desc'] = 'Shortname do campo de perfil que guarda a série ou ano do estudante, por exemplo "serieano"';
$string['medalhashortname'] = 'Shortname do campo de perfil: Medalha';
$string['medalhashortname_desc'] = 'Shortname do campo de perfil onde serão armazenados os resultados das medalhas, por exemplo "medalha"';
$string['normalizenotesdefault'] = 'Normalizar notas por padrão';

// Abas.
$string['tabactivities'] = 'Ranking de atividades';
$string['tabmedals'] = 'Medalhas 60/40';

// Página de ranking.
$string['activityrankingdesc'] = 'Selecione itens avaliados e atividades para calcular um ranking personalizado. É possível normalizar notas e atribuir um valor de pontos às conclusões.';
$string['activityranking'] = 'Resultados do ranking de atividades';
$string['rank'] = 'Posição';
$string['user'] = 'Usuário';
$string['totalpoints'] = 'Total de pontos';

// Página de medalhas.
$string['medalstub'] = 'A interface de cálculo de medalhas não está totalmente implementada nesta prévia. Use a tarefa agendada ou CLI para calcular medalhas.';

// Formulário de fases.
$string['form_gamificada'] = 'Categoria Gamificada';
$string['form_escrita'] = 'Categoria Escrita';
$string['form_mentionthreshold'] = 'Limite para menção honrosa (percentual)';
$string['form_scheduleenabled'] = 'Habilitar cálculo diário';

// Novos campos para modo manual de cálculo.
$string['form_calcmode'] = 'Modo de cálculo';
$string['form_mode_category'] = 'Por categoria de notas';
$string['form_mode_manual'] = 'Manual (seleção de atividades)';
$string['form_gam_gradeitems'] = 'Fase Gamificada - itens com nota';
$string['form_gam_cmids'] = 'Fase Gamificada - atividades sem nota';
$string['form_esc_gradeitems'] = 'Fase Escrita - itens com nota';
$string['form_esc_cmids'] = 'Fase Escrita - atividades sem nota';
$string['form_gam_weight'] = 'Peso da fase Gamificada (%)';
$string['form_esc_weight'] = 'Peso da fase Escrita (%)';

// Mensagens de feedback e títulos.
$string['configsaved'] = 'Configuração salva com sucesso.';
$string['phaseconfigtitle'] = 'Configuração das fases';
$string['medalresults'] = 'Resultados das medalhas';
$string['serie'] = 'Série/Ano';
$string['gamificada'] = 'Gamificada';
$string['escrita'] = 'Escrita';
$string['media'] = 'Média';
$string['medal'] = 'Medalha';

// Formulário de premiações.
$string['form_awardmode'] = 'Modo de premiação';
$string['form_mode_fixed'] = 'Quantidade fixa';
$string['form_mode_percentile'] = 'Percentil';
$string['form_gold'] = 'Ouro - quantidade/percentual';
$string['form_silver'] = 'Prata - quantidade/percentual';
$string['form_bronze'] = 'Bronze - quantidade/percentual';

// Tarefas.
$string['task_recalculate'] = 'Recalcular medalhas (ONEE)';

// Privacidade.
$string['privacy:metadata:local_onee_med_results'] = 'Armazena os resultados mais recentes do cálculo de medalhas por curso e usuário.';
$string['privacy:metadata:courseid'] = 'O curso associado ao ranking.';
$string['privacy:metadata:userid'] = 'O usuário ao qual o registro pertence.';
$string['privacy:metadata:serievalue'] = 'O valor de série/ano extraído do campo de perfil do usuário.';
$string['privacy:metadata:gamificada'] = 'Percentual normalizado para a categoria gamificada.';
$string['privacy:metadata:escrita'] = 'Percentual normalizado para a categoria escrita.';
$string['privacy:metadata:media'] = 'Média ponderada (60/40) das notas gamificada e escrita.';
$string['privacy:metadata:rank'] = 'A posição do usuário na classificação geral.';
$string['privacy:metadata:medalha'] = 'Qual medalha (se houver) o usuário recebeu.';
$string['privacy:metadata:calculatedat'] = 'Timestamp em que o cálculo foi realizado.';