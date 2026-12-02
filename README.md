# Northbyte - PrestaShop amb IA local

Projecte desenvolupat per a la pràctica AP04 d'ASIX.

Northbyte és un entorn de comerç electrònic basat en PrestaShop 9, MariaDB i Ollama. Incorpora un mòdul personalitzat que analitza les opinions dels clients i genera respostes automàtiques mitjançant intel·ligència artificial local.

## Integrants i responsabilitats

- Izan Velázquez: desplegament Docker, mòdul principal de PrestaShop, hooks, configuració i integració.
- Taylor Uriña: client d'intel·ligència artificial, classificació de sentiments i generació de respostes.
- Fèlix Solé: emmagatzematge de les opinions i respostes en MariaDB.

## Tecnologies utilitzades

- PrestaShop 9
- PHP 8.4
- MariaDB 11.4
- Docker i Docker Compose
- Ollama
- Model Gemma 2 (gemma2:2b)
- Git i GitHub

## Funcionament del mòdul

El mòdul personalitzat `northbytesentiment` permet:

1. Capturar opinions enviades pels clients.
2. Guardar-ne el text en MariaDB, amb un límit de 500 caràcters.
3. Detectar quan una opinió ha estat aprovada.
4. Classificar-ne el sentiment mitjançant Ollama.
5. Generar una resposta automàtica de màxim 200 caràcters.
6. Guardar la resposta i publicar-la a la fitxa del producte.
7. Configurar el model, l'URL de l'API, els sentiments i els prompts des del panell de PrestaShop.

La generació es realitza localment mitjançant Ollama, sense utilitzar una API comercial externa.

## Requisits

- Docker instal·lat.
- Docker Compose disponible.
- Connexió a Internet per descarregar les imatges i el model.
- Espai de disc i memòria suficients per executar els contenidors i Gemma 2.

## 1. Obtenir el projecte

Repositori:

https://github.com/ITB2526-IzanVelazquez/Northbyte

Clonar el repositori:

    git clone https://github.com/ITB2526-IzanVelazquez/Northbyte.git
    cd Northbyte

## 2. Configurar les variables d'entorn

Crear el fitxer de configuració:

    cp ap04-test/.env.example ap04-test/.env
    nano ap04-test/.env

Substituir els valors d'exemple per contrasenyes pròpies.

Variables necessàries:

- TEST_DB_ROOT_PASSWORD: administrador de MariaDB.
- TEST_DB_PASSWORD: usuari de la base de dades.
- TEST_ADMIN_PASSWORD: administrador de PrestaShop.

El fitxer .env està exclòs de GitHub.

## 3. Construir la imatge Docker

Des de la carpeta principal del projecte:

    docker build -f Dockerfile.ap04 -t nevedet/northbyte-prestashop:0.5.0 .

La imatge inclou el mòdul Northbyte Sentiment, les classes de Taylor i Fèlix i el script d'instal·lació automàtica.

## 4. Iniciar els contenidors

Executar:

    docker compose --project-directory ap04-test -f ap04-test/compose-final.yaml --profile ia up -d

Serveis:

- db: MariaDB 11.4.
- prestashop: PrestaShop 9 amb el mòdul personalitzat.
- ollama: servidor local d'intel·ligència artificial.

## 5. Descarregar Gemma 2

Executar:

    docker compose --project-directory ap04-test -f ap04-test/compose-final.yaml exec -T ollama ollama pull gemma2:2b

El model ocupa aproximadament 1,6 GB i queda guardat al volum d'Ollama.

## 6. Accedir a la botiga

Botiga:

http://localhost:8085/

Administració:

http://localhost:8085/admin-dev/

Correu d'administració:

admin-ap04@example.test

La contrasenya és la configurada a TEST_ADMIN_PASSWORD.

## 7. Instal·lació automàtica

El script ap04-test/scripts/10-northbyte-init.sh instal·la i activa el mòdul northbytesentiment.

També comprova el registre dels hooks de captura, aprovació i visualització.

La classe SentimentStorage crea la taula ps_northbytesentiment per emmagatzemar les opinions, els sentiments i les respostes.

## 8. Comprovar el funcionament

1. Obrir un producte de la botiga.
2. Enviar una opinió mitjançant Product Comments.
3. Accedir al panell d'administració.
4. Aprovar l'opinió, si requereix moderació.
5. Comprovar que Ollama analitza el sentiment.
6. Verificar que la resposta es desa a MariaDB.
7. Actualitzar la fitxa del producte i comprovar que apareix la resposta.

La generació és síncrona i pot tardar mentre el model processa l'opinió.

## 9. Consultar els contenidors

Comprovar els serveis:

    docker compose --project-directory ap04-test -f ap04-test/compose-final.yaml --profile ia ps

Consultar els registres:

    docker compose --project-directory ap04-test -f ap04-test/compose-final.yaml logs --tail=100 prestashop

## 10. Fitxers principals

- northbytesentiment.php: mòdul principal, configuració i hooks.
- classes/SentimentAiClient.php: comunicació amb Ollama.
- classes/SentimentStorage.php: emmagatzematge en MariaDB.
- views/templates/hook/sentiment-response.tpl: visualització de respostes.
- Dockerfile.ap04: construcció de la imatge personalitzada.
- ap04-test/compose-final.yaml: desplegament de proves.

## Resultat de les proves

S'ha verificat la generació automàtica de respostes i la seva visualització a PrestaShop.

També s'ha comprovat la instal·lació del mòdul des de zero amb Docker, la creació de la taula i el registre dels tres hooks.

Aquest entorn està preparat per a la pràctica acadèmica i no és un desplegament de producció.
