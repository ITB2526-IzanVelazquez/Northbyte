<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/SentimentStorage.php';
require_once __DIR__ . '/classes/SentimentAiClient.php';

class NorthbyteSentiment extends Module
{
    public function __construct()
    {
        $this->name = 'northbytesentiment';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Northbyte';
        $this->need_instance = 0;
        $this->bootstrap = true;

        $this->ps_versions_compliancy = [
            'min' => '9.0.0',
            'max' => '9.99.99',
        ];

        parent::__construct();

        $this->displayName = 'Northbyte Sentiment';
        $this->description = 'Analisis de sentimientos mediante IA local.';
    }

    public function install()
    {
        return parent::install()
            && SentimentStorage::createTable()
            && $this->registerHook([
                'actionAjaxDieProductCommentsPostCommentModuleFrontControllerdisplayBefore',
                'displayFooterProduct',
                'actionObjectProductCommentValidateAfter',
            ]);
    }

    public function uninstall()
    {
        return parent::uninstall();
    }


    // Valores por defecto de la configuracion.
    private function defaultSettings(): array
    {
        return [
            'NBS_SENTIMENTS' => 'alegria, malestar, neutralitat, enuig, sorpresa',
            'NBS_API_URL' => 'http://ollama:11434/api/generate',
            'NBS_MODEL' => 'gemma2:2b',

            'NBS_SENTIMENT_PROMPT' =>
                "Ets un analista de sentiments.\n"
                . "Classifica el text en UNA de les categories: {llista_sentiments}\n"
                . "Text: {text_usuari}\n"
                . "Respon nomes amb una etiqueta valida. "
                . "Si no hi ha un sentiment clar, utilitza neutralitat.",

            'NBS_REPLY_PROMPT' =>
                "Ets un assistent d'atencio al client.\n"
                . "Sentiment: {sentiment}\n"
                . "Missatge: {text_usuari}\n"
                . "Genera una resposta breu de maxim 200 caracters.\n"
                . "Adapta el to al sentiment, no utilitzis emojis "
                . "ni repeteixis el missatge. Respon nomes amb la resposta.",
        ];
    }

    // Recupera un parametre guardat a PrestaShop.
    private function setting(string $key, string $default): string
    {
        $value = Configuration::get($key);

        return ($value === false || $value === '')
            ? $default
            : (string) $value;
    }

    // Configuracio compartida amb la classe de Taylor.
    public function getAiSettings(): array
    {
        $defaults = $this->defaultSettings();
        $values = [];

        foreach ($defaults as $key => $default) {
            $values[$key] = $this->setting($key, $default);
        }

        return [
            'api_url' => $values['NBS_API_URL'],
            'model' => $values['NBS_MODEL'],
            'sentiments' => array_values(array_map(
                'trim',
                explode(',', $values['NBS_SENTIMENTS'])
            )),
            'sentiment_prompt' => $values['NBS_SENTIMENT_PROMPT'],
            'reply_prompt' => $values['NBS_REPLY_PROMPT'],
        ];
    }

    // Pagina de configuracion del modulo.
    public function getContent()
    {
        $output = '';
        $posted = [];

        if (Tools::isSubmit('submit' . $this->name)) {
            $defaults = $this->defaultSettings();

            foreach ($defaults as $key => $default) {
                $posted[$key] = trim((string) Tools::getValue($key, ''));
            }

            $sentiments = array_filter(array_map(
                'trim',
                explode(',', $posted['NBS_SENTIMENTS'])
            ));

            $url = $posted['NBS_API_URL'];
            $scheme = parse_url($url, PHP_URL_SCHEME);

            $valid = true;

            if (count($sentiments) < 2
                || count($sentiments) > 20
                || count($sentiments) !== count(array_unique($sentiments))) {
                $valid = false;
            }

            if (!filter_var($url, FILTER_VALIDATE_URL)
                || !in_array($scheme, ['http', 'https'], true)) {
                $valid = false;
            }

            if ($posted['NBS_MODEL'] === ''
                || strlen($posted['NBS_MODEL']) > 100) {
                $valid = false;
            }

            foreach (['NBS_SENTIMENT_PROMPT', 'NBS_REPLY_PROMPT'] as $key) {
                if ($posted[$key] === ''
                    || mb_strlen($posted[$key], 'UTF-8') > 5000
                    || strip_tags($posted[$key]) !== $posted[$key]) {
                    $valid = false;
                }
            }

            if ($valid) {
                $saved = true;

                foreach ($posted as $key => $value) {
                    if (!Configuration::updateValue($key, $value)) {
                        $saved = false;
                    }
                }

                if ($saved) {
                    $output .= $this->displayConfirmation(
                        'Configuracion guardada correctamente.'
                    );
                    $posted = [];
                } else {
                    $output .= $this->displayError(
                        'No se han podido guardar todos los parametros.'
                    );
                }
            } else {
                $output .= $this->displayError(
                    'Revisa los campos: sentimientos sin duplicados, '
                    . 'URL HTTP valida, modelo y prompts no vacios.'
                );
            }
        }

        return $output . $this->renderConfigForm($posted);
    }

    // Genera los cinco campos editables.
    private function renderConfigForm(array $posted = []): string
    {
        $form = [
            'form' => [
                'legend' => [
                    'title' => 'Northbyte Sentiment - Configuracion de IA',
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => 'Lista de sentimientos',
                        'name' => 'NBS_SENTIMENTS',
                        'required' => true,
                        'desc' => 'Separados por comas.',
                    ],
                    [
                        'type' => 'text',
                        'label' => 'URL de Ollama',
                        'name' => 'NBS_API_URL',
                        'required' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => 'Modelo de IA',
                        'name' => 'NBS_MODEL',
                        'required' => true,
                    ],
                    [
                        'type' => 'textarea',
                        'label' => 'Prompt de analisis de sentimiento',
                        'name' => 'NBS_SENTIMENT_PROMPT',
                        'rows' => 7,
                        'cols' => 70,
                        'required' => true,
                    ],
                    [
                        'type' => 'textarea',
                        'label' => 'Prompt de generacion de respuesta',
                        'name' => 'NBS_REPLY_PROMPT',
                        'rows' => 7,
                        'cols' => 70,
                        'required' => true,
                    ],
                ],
                'submit' => [
                    'title' => 'Guardar configuracion',
                    'class' => 'btn btn-default pull-right',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = $this->table;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->context->link->getAdminLink(
            'AdminModules',
            false,
            [],
            ['configure' => $this->name]
        );
        $helper->submit_action = 'submit' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');

        foreach ($this->defaultSettings() as $key => $default) {
            $helper->fields_value[$key] = $posted[$key]
                ?? $this->setting($key, $default);
        }

        return $helper->generateForm([$form]);
    }


    // Muestra las respuestas reales de las resenas aprobadas.
    public function hookDisplayFooterProduct($params)
    {
        $productId = (int) Tools::getValue('id_product');

        if ($productId <= 0) {
            return '';
        }

        $responses = SentimentStorage::getPublishedByProduct($productId);
        $visible = [];

        foreach ($responses as $response) {
            if (($response['source_type'] ?? '') !== 'product_review') {
                continue;
            }

            $reviewId = (int) ($response['source_id'] ?? 0);

            if ($reviewId <= 0 || empty($response['generated_reply'])) {
                continue;
            }

            // Solo mostrar respuestas de resenas aprobadas y no eliminadas.
            $approved = (bool) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'product_comment`'
                . ' WHERE `id_product_comment` = ' . $reviewId
                . ' AND `id_product` = ' . $productId
                . ' AND `validate` = 1 AND `deleted` = 0'
            );

            if ($approved) {
                $visible[] = $response;
            }
        }

        if (empty($visible)) {
            return '';
        }

        $this->context->smarty->assign(
            'nb_published_responses',
            $visible
        );

        return $this->display(
            __FILE__,
            'views/templates/hook/sentiment-response.tpl'
        );
    }

    // Captura la respuesta AJAX de una nueva opinion.
    public function hookActionAjaxDieProductCommentsPostCommentModuleFrontControllerdisplayBefore($params)
    {
        $raw = $params['value'] ?? null;

        if (!is_string($raw)) {
            return;
        }

        $data = json_decode($raw, true);

        // Solo procesar comentarios guardados correctamente.
        if (
            !is_array($data) ||
            empty($data['success']) ||
            !isset($data['product_comment']) ||
            !is_array($data['product_comment'])
        ) {
            return;
        }

        $comment = $data['product_comment'];

        $commentId = (int) ($comment['id_product_comment'] ?? 0);
        $productId = (int) ($comment['id_product'] ?? 0);

        $text = trim((string) ($comment['content'] ?? ''));
        $text = mb_substr($text, 0, 500, 'UTF-8');

        if ($commentId <= 0 || $productId <= 0 || $text === '') {
            return;
        }

        // Guardar la resena mediante la clase de Felix.
        $captureId = SentimentStorage::saveCapturedText(
            'product_review',
            $commentId,
            $productId,
            $text
        );

        if ($captureId <= 0) {
            PrestaShopLogger::addLog(
                'NORTHBYTE: error al guardar resena ' . $commentId,
                3
            );
            return;
        }

        // Conservamos el log para verificar la captura.
        $logText = preg_replace('/\s+/u', ' ', $text);

        PrestaShopLogger::addLog(
            sprintf(
                'NORTHBYTE CAPTURA | source_type=product_review | source_id=%d | product_id=%d | text=%s',
                $commentId,
                $productId,
                $logText ?? $text
            ),
            1,
            null,
            'ProductComment',
            $commentId,
            true
        );
    }

    // Procesa automaticamente una resena aprobada.
    public function hookActionObjectProductCommentValidateAfter($params)
    {
        $object = $params['object'] ?? null;

        if (!is_object($object)) {
            return;
        }

        // Compatible con los dos tipos de objeto de productcomments.
        $reviewId = 0;

        if (method_exists($object, 'getId')) {
            $reviewId = (int) $object->getId();
        } elseif (isset($object->id)) {
            $reviewId = (int) $object->id;
        }

        if ($reviewId <= 0) {
            return;
        }

        $db = Db::getInstance();

        // Verificar la aprobacion directamente en MariaDB.
        $review = $db->getRow(
            'SELECT `id_product`, `content` FROM `'
            . _DB_PREFIX_ . 'product_comment`'
            . ' WHERE `id_product_comment` = ' . $reviewId
            . ' AND `validate` = 1 AND `deleted` = 0'
        );

        if (!$review) {
            return;
        }

        $productId = (int) $review['id_product'];

        $captureId = SentimentStorage::saveCapturedText(
            'product_review',
            $reviewId,
            $productId,
            (string) $review['content']
        );

        if ($captureId <= 0) {
            PrestaShopLogger::addLog(
                'NORTHBYTE AUTO: No se pudo guardar la resena ' . $reviewId,
                3
            );
            return;
        }

        $table = _DB_PREFIX_ . SentimentStorage::TABLE;

        $capture = $db->getRow(
            'SELECT `text_content`, `status` FROM `'
            . $table . '` WHERE `id_capture` = ' . $captureId
        );

        if (!$capture) {
            return;
        }

        // No repetir respuestas ya publicadas.
        if ($capture['status'] === 'published') {
            return;
        }

        // Si ya esta analizada, terminar la publicacion.
        if ($capture['status'] === 'analyzed') {
            SentimentStorage::markPublished($captureId);
            return;
        }

        try {
            $settings = $this->getAiSettings();
            $text = (string) $capture['text_content'];

            $sentiment = SentimentAiClient::analyzeSentiment(
                $text,
                $settings
            );

            $reply = SentimentAiClient::generateReply(
                $text,
                $sentiment,
                $settings
            );

            if (!SentimentStorage::saveAiResult(
                $captureId,
                $sentiment,
                $reply
            )) {
                throw new RuntimeException(
                    'No se pudo guardar el resultado de la IA'
                );
            }

            if (!SentimentStorage::markPublished($captureId)) {
                throw new RuntimeException(
                    'No se pudo publicar la respuesta'
                );
            }

            PrestaShopLogger::addLog(
                'NORTHBYTE AUTO OK | resena=' . $reviewId
                . ' | sentimiento=' . $sentiment,
                1
            );
        } catch (Throwable $e) {
            SentimentStorage::markFailed(
                $captureId,
                $e->getMessage()
            );

            PrestaShopLogger::addLog(
                'NORTHBYTE AUTO ERROR | resena=' . $reviewId
                . ' | ' . $e->getMessage(),
                3
            );
        }
    }

}
