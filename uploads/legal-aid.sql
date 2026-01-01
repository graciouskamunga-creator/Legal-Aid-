create database legal_aid;
use legal_aid;
create table users(
id INT auto_increment primary key, 
role enum ('admin', 'lawyer','paralegal', 'client') not  null default 'client',
name varchar (150) not null,
email varchar(150) not null,
phon varchar(10),
pasword_hash varchar (255) not null,
created_at timestamp default current_timestamp,
last_login timestamp null);

create table profiles(
user_id int auto_increment primary key,
address varchar(255),
national_id varchar(50),
foreign key (user_id) references users(id) on delete cascade);

create table cases(
id int auto_increment primary key,
case_number varchar(50) not null unique,
title varchar(255) not null,
description text,
client_id int not null,
assigned_to int not null,
status enum('open','in_progress','closed','on_hold') default 'open',
created_at timestamp default current_timestamp,
updated_at timestamp default current_timestamp on update current_timestamp,
foreign key (client_id) references users(id),
foreign key (assigned_to) references users(id));


create table appointments(
id int auto_increment primary key,
client_id int not null,
staff_id int,
case_id int,
appointment_time datetime not null,
status enum('pending','confirmed','completed','cancelled') default 'pending',
foreign key (client_id) references users(id),
foreign key (staff_id)references users(id),
foreign key (case_id) references cases(id));

create table documents(
id int auto_increment primary key,
case_Id int,
uploaded_by int not null,
filename varchar(255) not null,
original_name varchar(255) not null,
mime varchar(100),
version int default 1,
uploaded_at timestamp default current_timestamp,
access_role enum('client','lawyer','paralegal','admin','all') default 'lawyer',
foreign key (case_id) references cases(id),
foreign key (uploaded_by) references users(id));

create table messages(
id int auto_increment primary key,
from_user int not null,
to_user int not null,
case_id int,
body text,
seen boolean default false,
sent_at timestamp default current_timestamp,
foreign key(from_user) references users(id),
foreign key(to_user) references users(id),
foreign key(case_id) references cases(id));


create table payments(
id int auto_increment primary key,
user_id int,
case_id int,
amount decimal(10,2) not null,
provider varchar(100),
provdier_txn_id varchar(255),
status enum('pending','success','failed') default 'pending',
created_at timestamp default current_timestamp,
foreign key(user_id) references users(id),
foreign key(case_id) references cases(id));

create table notifications(
id int auto_increment primary key,
user_id int,
title varchar(255),
body text,
is_read boolean default false,
created_at timestamp default current_timestamp,
foreign key(user_id) references users(id));

create table audit_logs(
id int auto_increment primary key,
user_id int,
action varchar(255),
details text,
created_at timestamp default current_timestamp,
foreign key(user_id) references users(id));

insert into users (role,name,email,password_hash)
values ('admin','system admin','admin@example.com','$2y$10$wH6Ys7wC/oeK3b6qf5oB3.70aFJ0lqz6uQ3R5HkxX3qnm7wK9V7qW');











