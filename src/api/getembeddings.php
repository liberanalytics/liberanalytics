<?php

    /*
    * Retrieve vector embeddings for sample post chunks using the
    * OpenAI embeddings API.
    *
    * Validate the response structure and vector data before
    * transforming the data for persistence in PostgreSQL.
    */

    require_once(dirname(__DIR__, 2) . "/" . 'vendor/autoload.php');

    use classes\LaConfig;
    use classes\LaData;
    use enums\CrudOperation;
    use enums\CrudType;
    use enums\CrudResultsetType;
    use enums\CrudFetchStyle;

    $laConfig = new LaConfig();
    $laData = new LaData();    

    // Verify a post name was supplied.
    $postName = trim($argv[1] ?? '');
    if ($postName === '') {
        echo "Post name is required." . PHP_EOL;
        exit(1);
    }

    // Validate the post name is in the post name domain membership.
    $post = $laData->crudData(
        CrudOperation::GETPOSTS,
        CrudType::CRUDREAD,
        CrudResultsetType::RESULTSET_ROWS,
        CrudFetchStyle::FETCHSTYLE_ASSOC,
        ['post_name' => $postName]						
    )[0] ?? null;
    if (!$post) {
        echo "Invalid post name.";
        exit(1);
    }

    // Retrieve the post name from the CLI arguments and construct
    // the path to its source JSON file and verify the file exists.    
    $vectorJSONDir = __DIR__ . '/../../sql/liberanalytics/dml/seed/vectorchunks';
    $vectorJSONFile = $vectorJSONDir . '/' . $post['post_name'] . '.json';
    if (!is_file($vectorJSONFile)) {
        echo "Source JSON file does not exist." . PHP_EOL;
        exit(1);
    }

    // Extract and decode the source chunk JSON data; validate that
    // the resulting value is a nonempty array list, exiting if
    // validation fails.
    $vectorData = json_decode(
        file_get_contents($vectorJSONFile),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    if (!is_array($vectorData) ||
        !array_is_list($vectorData) ||
        empty($vectorData)) {
        echo "Invalid source chunk data." . PHP_EOL;
        exit(1);
    }

    // Define the cURL request payload parameters and encode the
    // resulting array as JSON, throwing a JsonException if
    // encoding fails.
    $requestData = [
        'model'           => 'text-embedding-3-small',
        'dimensions'      => 1536,
        'encoding_format' => 'float',
        'input'           => array_column($vectorData, 'chunk')
    ];
    $requestJSON = json_encode(
        $requestData,
        JSON_THROW_ON_ERROR
    );

    // Configure the PHP cURL request to https://api.openai.com/v1/embeddings; define the
    // headers and post field data.    
    $apiKey = trim(file_get_contents(getenv('OPENAI_API_KEY')));
    $ch = curl_init('https://api.openai.com/v1/embeddings');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS     => $requestJSON
    ]);


    $responseJSON = curl_exec($ch);    
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

?>
