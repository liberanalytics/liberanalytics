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

    // Retrieve the posts.
    $posts = $laData->crudData(
        CrudOperation::GETPOSTS,
        CrudType::CRUDREAD,
        CrudResultsetType::RESULTSET_ROWS,
        CrudFetchStyle::FETCHSTYLE_ASSOC					
    );

    // The dir containing source chunk jsons.
    $vectorChunksDir = __DIR__ . '/../../sql/liberanalytics/dml/seed/vectorchunks';

    foreach($posts as $post)
    {

        // Define the post name.
        $postName = $post['post_name'];
        
        // Retrieve the post name from posts data and construct
        // the path to its chunks JSON file and verify the file exists.    
        $vectorChunksFile = $vectorChunksDir . '/' . $postName . '.json';
        if (is_file($vectorChunksFile))
        {
            try 
            {
                // Extract and deserialize the source chunk JSON data.
                $vectorData = json_decode(
                    file_get_contents($vectorChunksFile),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                // Validate that the resulting value is a nonempty array list.
                if (!is_array($vectorData) ||
                    !array_is_list($vectorData) ||
                    empty($vectorData)) {
                    echo "Invalid source chunk data." . PHP_EOL;
                    exit(1);
                }

                // Define the embedding API request payload.
                $requestData = [
                    'model'           => 'text-embedding-3-small',
                    'dimensions'      => 1536,
                    'encoding_format' => 'float',
                    'input'           => array_column($vectorData, 'chunk')
                ];

                // Serialize the request payload as JSON.
                $requestJSON = json_encode(
                    $requestData,
                    JSON_THROW_ON_ERROR
                );

            } 
            catch (JsonException $e)
            {
                echo "Embedding request preparation failed: " .
                    $e->getMessage() . PHP_EOL;
                exit(1);
            }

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

            // Execute the curl request.
            $responseJSON = curl_exec($ch);    
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);

            // Handle cURL transport failures. 
            if ($responseJSON === false) {
                echo "cURL error: " . $curlError . PHP_EOL;
                exit(1);
            }

            // Handle unsuccessful HTTP responses.
            if ($httpCode !== 200) {
                echo "HTTP error: " . $httpCode . PHP_EOL;
                echo $responseJSON . PHP_EOL;
                exit(1);
            }

            // Deserialize the JSON response into an associative PHP array.
            try
            {
                $responseData = json_decode(
                    $responseJSON,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } 
            catch (JsonException $e)
            {
                echo "JSON deserialization error: " . $e->getMessage() . PHP_EOL;
                exit(1);
            }
            
            // Validate that the deserialized data returned in the API response
            // is of structural and data integrity requirements.
            if (!is_array($responseData) ||
                ($responseData['model'] ?? null) !== $requestData['model'] ||
                !is_array($responseData['data'] ?? null) ||
                !array_is_list($responseData['data']) ||
                count($responseData['data']) !== count($requestData['input'])) {
                echo "Invalid embedding API response structure." . PHP_EOL;
                exit(1);
            }

            // Retrieve & store the model and embedding from the API response.
            foreach($responseData['data'] as $chunk)
            {        
                $embeddingModel = $responseData['model'];
                $chunkIndex = $chunk['index'];
                $chunkEmbedding = $chunk['embedding'];
                $vectorData[$chunkIndex]['embedding_model'] = $embeddingModel;
                $vectorData[$chunkIndex]['embedding'] = $chunkEmbedding;
            }

            // Serialize and persist the enriched vector data as a json file.
            $vectorEmbeddingFile = __DIR__ .
                '/../../sql/liberanalytics/dml/seed/vectorembeddings/' .
                $postName . '.json';

            try 
            {
                $vectorJSON = json_encode(
                    $vectorData,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES |
                    JSON_THROW_ON_ERROR
                );
            } 
            catch (JsonException $e)
            {
                echo "Embedding serialization error: " .
                    $e->getMessage() . PHP_EOL;
                exit(1);
            }

            if (file_put_contents($vectorEmbeddingFile, $vectorJSON . PHP_EOL) === false)
            {
                echo "Unable to write enriched embedding data." . PHP_EOL;
                exit(1);
            }
        }
    }

?>
