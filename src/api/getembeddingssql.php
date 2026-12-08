<?php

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

    // Dir containing source chunk jsons.   
    $vectorEmbeddingsDir = __DIR__ . '/../../sql/liberanalytics/dml/seed/vectorembeddings';

    // SQL values clause accumulator.
    $sqlStmtValues = '';

    // SQL insert header.
    $sqlHeader = 
                
    '-- Seed data: liberanalytics.post_chunks

    INSERT INTO liberanalytics.post_chunks
    (
        post_name,
        chunk_no,
        chunk_name,
        chunk,
        embedding_model,
        embedding
    )

    VALUES ';    

    // Loop through the posts.
    foreach($posts as $post)
    {
        // Define the post name.
        $postName = $post['post_name'];

        // Define the enriched vector data file per post; confirm file exists
        // before trying to deserialize for SQL insert serialization.
        $vectorEmbeddingsFile = $vectorEmbeddingsDir . '/' . $postName . '.json';
        if (is_file($vectorEmbeddingsFile))
        {
            try 
            {
                $vectorEmbeddingsArray = json_decode(
                    file_get_contents($vectorEmbeddingsFile),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            }
            catch (JsonException $e)
            {
                echo "Embedding serialization error: " .
                    $e->getMessage() . PHP_EOL;
                exit(1);
            }

            // Loop through ea. post's chunks accumulating 1 SQL value clause per chunk.
            foreach($vectorEmbeddingsArray as $vectorEmbedding)
            {
                $vectorEmbeddingComponents = '[' . implode(',', $vectorEmbedding['embedding']) . ']';
                $vectorChunkName = str_replace("'", "''", $vectorEmbedding['chunk_name']);
                $vectorChunk = str_replace("'", "''", $vectorEmbedding['chunk']);
                $sqlValues = <<<SQL
 
                    (
                        '{$vectorEmbedding['post_name']}',
                        {$vectorEmbedding['chunk_no']},
                        '{$vectorChunkName}',
                        '{$vectorChunk}',
                        '{$vectorEmbedding['embedding_model']}',
                        '{$vectorEmbeddingComponents}'
                    ),
                    
                SQL;
                $sqlStmtValues .= $sqlValues;
            }
        }
    }

    // Create the full SQL insert stmt.
    $sqlStmt = $sqlHeader . rtrim($sqlStmtValues, ", \t\n\r") . ';' . PHP_EOL;

    // Serialize as a single SQL insert stmt the vector embedding data.
    $sqlInsertFile = __DIR__ .
    '/../../sql/liberanalytics/dml/seed/core/liberanalytics.post_chunks.sql';

    // Store the sql serialized vector data.
    if (file_put_contents($sqlInsertFile, $sqlStmt) === false)
    {
        echo "Unable to write enriched embedding data." . PHP_EOL;
        exit(1);
    }

?>