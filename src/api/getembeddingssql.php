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

    $vectorDMLFile = __DIR__ .
        '/../../sql/liberanalytics/dml/seed/vectordml/' .
        $postName . '.sql';

    try {
        $vectorArray = json_encode(
            $vectorData,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException $e) {
        echo "Embedding serialization error: " .
            $e->getMessage() . PHP_EOL;
        exit(1);
    }

    if (file_put_contents($vectorEmbeddingFile, $vectorJSON . PHP_EOL) === false) {
        echo "Unable to write enriched embedding data." . PHP_EOL;
        exit(1);
    }

    echo "Generated: " . $vectorEmbeddingFile . PHP_EOL;

?>