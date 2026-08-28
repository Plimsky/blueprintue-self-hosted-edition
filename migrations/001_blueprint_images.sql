create table if not exists blueprint_images
(
    id int unsigned auto_increment
        primary key,
    id_blueprint int unsigned not null,
    filename varchar(255) not null,
    caption varchar(255) null,
    sort_order int unsigned default 0 not null,
    created_at datetime not null
)
charset=utf8mb4;
