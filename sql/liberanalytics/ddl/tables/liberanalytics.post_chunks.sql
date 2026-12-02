-- Table: liberanalytics.post_chunks

DROP TABLE IF EXISTS liberanalytics.post_chunks;

CREATE TABLE liberanalytics.post_chunks (
    post_name        text         NOT NULL,
    chunk_no         integer      NOT NULL,
    chunk_name       text         NOT NULL,
    chunk            text         NOT NULL,
    embedding_model  text         NOT NULL,
    embedding        vector(1536) NOT NULL,

    CONSTRAINT pk_post_chunks
        PRIMARY KEY (post_name, chunk_no),

    CONSTRAINT fk_post_chunks_posts
        FOREIGN KEY (post_name)
        REFERENCES liberanalytics.posts (post_name)
        ON DELETE CASCADE,

    CONSTRAINT ck_post_chunks_chunk_no
        CHECK (chunk_no > 0)
);
