SELECT

chunks.post_name,
chunks.chunk_no,
chunks.chunk_name,
chunks.chunk,
chunks.embedding_model,
chunks.embedding

FROM liberanalytics.post_chunks AS chunks

WHERE chunks.post_name = 'semanticsearch';