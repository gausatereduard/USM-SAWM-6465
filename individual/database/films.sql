INSERT INTO films (title_ru, original_title, release_year, genre) VALUES
    ('Окно во двор', 'Rear Window', 1954, 'Детектив'),
    ('Назад в будущее', 'Back to the Future', 1985, 'Фантастика'),
    ('Парк Юрского периода', 'Jurassic Park', 1993, 'Приключения'),
    ('Шоу Трумана', 'The Truman Show', 1998, 'Драма'),
    ('Амели', 'Le Fabuleux Destin d''Amélie Poulain', 2001, 'Комедия'),
    ('Унесённые призраками', '千と千尋の神隠し', 2001, 'Анимация'),
    ('ВАЛЛ·И', 'WALL·E', 2008, 'Анимация'),
    ('Отель „Гранд Будапешт“', 'The Grand Budapest Hotel', 2014, 'Комедия')
ON CONFLICT (original_title, release_year) DO NOTHING;
