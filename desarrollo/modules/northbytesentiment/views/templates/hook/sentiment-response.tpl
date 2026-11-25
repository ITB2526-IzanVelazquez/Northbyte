
<section class="northbyte-sentiment-demo"
         style="border:1px solid #ddd;padding:20px;margin:20px 0;border-radius:8px;">

    <h4>Northbyte - Atencion al cliente</h4>

    <p>
        <strong>Respuesta a la opinion #{$nb_demo_comment_id|intval}</strong>
    </p>

    <p>{$nb_demo_reply|escape:'html':'UTF-8'}</p>

    <small>
        Demostracion: respuesta simulada.
        Pendiente de integrar Ollama.
    </small>

</section>
