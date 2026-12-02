<section class="northbyte-sentiment-replies"
         style="border:1px solid #ddd;padding:20px;margin:20px 0;border-radius:8px;">

    <h4>Northbyte - Atencion al cliente</h4>

    {foreach from=$nb_published_responses item=nb_response}
        <div style="margin-top:12px;">
            <p>
                <strong>
                    Respuesta a la opinion #{$nb_response.source_id|intval}
                </strong>
            </p>

            <p>{$nb_response.generated_reply|escape:'html':'UTF-8'}</p>
        </div>
    {/foreach}

</section>
