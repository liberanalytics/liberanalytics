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
    // the path to its vector embeddings JSON file verifying it exists.    
    $vectorEmbeddingsDir = __DIR__ . '/../../sql/liberanalytics/dml/seed/vectorembeddings';
    $vectorEmbeddingsFile = $vectorEmbeddingsDir . '/' . $post['post_name'] . '.json';
    if (!is_file($vectorEmbeddingsFile)) {
        echo "Source JSON file does not exist." . PHP_EOL;
        exit(1);
    }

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

    $sqlStmtValues = '';
    $sqlValues = '';
    foreach($vectorEmbeddingsArray as $vectorEmbedding)
    {
        $vectorEmbeddingComponents = '[' . implode(',', $vectorEmbedding['embedding']) . ']';
        $sqlValues = <<<SQL

        (
            '{$vectorEmbedding['post_name']}',
            {$vectorEmbedding['chunk_no']},
            '{$vectorEmbedding['chunk_name']}',
            '{$vectorEmbedding['chunk']}',
            '{$vectorEmbedding['embedding_model']}',
            '{$vectorEmbeddingComponents}'
        )
        
        SQL;
        $sqlStmtValues .= $sqlValues;
    }

    $sqlValues .= ';';

    $sqlStmt = $sqlHeader . $sqlStmtValues;

    file_put_contents('/home/ariadnesr/vectorinsert_eg.txt', $sqlStmt);

    
    // printf("%s\n", $vectorEmbeddingComponents);    


    // Serialize as an SQL upsert stmt the vector embedding data.
    $vectorDMLFile = __DIR__ .
    '/../../sql/liberanalytics/dml/seed/vectordml/' .
    $postName . '.sql'; 

?>