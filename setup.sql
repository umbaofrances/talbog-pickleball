-- TALBOG PICKLEBALL DATABASE

-- SETTINGS
SET ANSI_NULLS ON;
SET QUOTED_IDENTIFIER ON;
SET NOCOUNT ON;
GO

-- CREATE DATABASE
USE master;
GO

IF DB_ID('PickleballHub') IS NOT NULL
BEGIN
    ALTER DATABASE PickleballHub SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE PickleballHub;
END
GO

CREATE DATABASE PickleballHub;
GO

USE PickleballHub;
GO

-- CITIES
CREATE TABLE Cities (
    city_id     INT IDENTITY(1,1) NOT NULL,
    city_name   NVARCHAR(60)      NOT NULL,
    province    NVARCHAR(60)      NOT NULL,
    CONSTRAINT PK_Cities PRIMARY KEY (city_id),
    CONSTRAINT UQ_Cities_Name UNIQUE (city_name, province)
);
GO

-- USERS
CREATE TABLE Users (
    user_id        INT IDENTITY(1,1) NOT NULL,
    first_name     NVARCHAR(50)      NOT NULL,
    last_name      NVARCHAR(50)      NOT NULL,
    email          NVARCHAR(100)     NOT NULL,
    mobile         VARCHAR(15)       NULL,
    password_hash  VARCHAR(255)      NOT NULL,
    user_role      VARCHAR(10)       NOT NULL CONSTRAINT DF_Users_Role DEFAULT 'Player',
    skill_level    VARCHAR(15)       NULL,
    created_at     DATETIME2(0)      NOT NULL CONSTRAINT DF_Users_Created DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Users PRIMARY KEY (user_id),
    CONSTRAINT UQ_Users_Email UNIQUE (email),
    CONSTRAINT CK_Users_Role CHECK (user_role IN ('Player', 'Manager')),
    CONSTRAINT CK_Users_Skill CHECK (skill_level IN ('Beginner', 'Intermediate', 'Advanced')),
    CONSTRAINT CK_Users_Mobile CHECK (mobile NOT LIKE '%[^0-9]%')
);
GO

-- VENUES
CREATE TABLE Venues (
    venue_id     INT IDENTITY(1,1) NOT NULL,
    venue_name   NVARCHAR(80)      NOT NULL,
    address      NVARCHAR(150)     NOT NULL,
    city_id      INT               NOT NULL,
    manager_id   INT               NOT NULL,
    description  NVARCHAR(400)     NOT NULL,
    open_time    TIME(0)           NOT NULL,
    close_time   TIME(0)           NOT NULL,
    photo        VARCHAR(100)      NOT NULL CONSTRAINT DF_Venues_Photo DEFAULT 'venue-default.jpg',
    CONSTRAINT PK_Venues PRIMARY KEY (venue_id),
    CONSTRAINT UQ_Venues_Name UNIQUE (venue_name),
    CONSTRAINT FK_Venues_Cities FOREIGN KEY (city_id) REFERENCES Cities (city_id),
    CONSTRAINT FK_Venues_Users FOREIGN KEY (manager_id) REFERENCES Users (user_id),
    CONSTRAINT CK_Venues_Hours CHECK (close_time > open_time)
);
GO

-- COURTS
CREATE TABLE Courts (
    court_id     INT IDENTITY(1,1) NOT NULL,
    venue_id     INT               NOT NULL,
    court_name   NVARCHAR(50)      NOT NULL,
    court_type   VARCHAR(10)       NOT NULL,
    court_use    VARCHAR(10)       NOT NULL CONSTRAINT DF_Courts_Use DEFAULT 'Rental',
    hourly_rate  DECIMAL(8,2)      NOT NULL,
    CONSTRAINT PK_Courts PRIMARY KEY (court_id),
    CONSTRAINT UQ_Courts_Name UNIQUE (venue_id, court_name),
    CONSTRAINT FK_Courts_Venues FOREIGN KEY (venue_id) REFERENCES Venues (venue_id),
    CONSTRAINT CK_Courts_Type CHECK (court_type IN ('Indoor', 'Covered', 'Outdoor')),
    CONSTRAINT CK_Courts_Use CHECK (court_use IN ('Rental', 'Open Play', 'Closed')),
    CONSTRAINT CK_Courts_Rate CHECK (hourly_rate > 0)
);
GO

-- TIME SLOTS
CREATE TABLE TimeSlots (
    slot_id     TINYINT  NOT NULL,
    start_time  TIME(0)  NOT NULL,
    end_time    TIME(0)  NOT NULL,
    CONSTRAINT PK_TimeSlots PRIMARY KEY (slot_id),
    CONSTRAINT UQ_TimeSlots_Start UNIQUE (start_time),
    CONSTRAINT CK_TimeSlots_Order CHECK (end_time > start_time)
);
GO

-- BOOKINGS
CREATE TABLE Bookings (
    booking_id      INT IDENTITY(1,1) NOT NULL,
    court_id        INT               NOT NULL,
    user_id         INT               NOT NULL,
    slot_id         TINYINT           NOT NULL,
    booking_date    DATE              NOT NULL,
    booking_status  VARCHAR(10)       NOT NULL CONSTRAINT DF_Bookings_Status DEFAULT 'Confirmed',
    created_at      DATETIME2(0)      NOT NULL CONSTRAINT DF_Bookings_Created DEFAULT SYSDATETIME(),
    CONSTRAINT PK_Bookings PRIMARY KEY (booking_id),
    CONSTRAINT FK_Bookings_Courts FOREIGN KEY (court_id) REFERENCES Courts (court_id),
    CONSTRAINT FK_Bookings_Users FOREIGN KEY (user_id) REFERENCES Users (user_id),
    CONSTRAINT FK_Bookings_TimeSlots FOREIGN KEY (slot_id) REFERENCES TimeSlots (slot_id),
    CONSTRAINT CK_Bookings_Status CHECK (booking_status IN ('Confirmed', 'Completed', 'Cancelled'))
);
GO

-- NO DOUBLE BOOKING
CREATE UNIQUE INDEX UQ_Bookings_Slot
ON Bookings (court_id, booking_date, slot_id)
WHERE booking_status <> 'Cancelled';
GO

-- OPEN PLAY SESSIONS
CREATE TABLE OpenPlaySessions (
    session_id    INT IDENTITY(1,1) NOT NULL,
    venue_id      INT               NOT NULL,
    session_name  NVARCHAR(80)      NOT NULL,
    skill_level   VARCHAR(15)       NOT NULL CONSTRAINT DF_Sessions_Skill DEFAULT 'Mixed',
    play_date     DATE              NOT NULL,
    start_time    TIME(0)           NOT NULL,
    end_time      TIME(0)           NOT NULL,
    court_count   TINYINT           NOT NULL,
    max_players   TINYINT           NOT NULL,
    price         DECIMAL(8,2)      NOT NULL,
    CONSTRAINT PK_OpenPlaySessions PRIMARY KEY (session_id),
    CONSTRAINT UQ_OpenPlaySessions_Start UNIQUE (venue_id, play_date, start_time),
    CONSTRAINT FK_OpenPlaySessions_Venues FOREIGN KEY (venue_id) REFERENCES Venues (venue_id),
    CONSTRAINT CK_OpenPlaySessions_Skill CHECK (skill_level IN ('Mixed', 'Beginner', 'Intermediate', 'Advanced')),
    CONSTRAINT CK_OpenPlaySessions_Time CHECK (end_time > start_time),
    CONSTRAINT CK_OpenPlaySessions_Courts CHECK (court_count BETWEEN 1 AND 20),
    CONSTRAINT CK_OpenPlaySessions_Players CHECK (max_players BETWEEN 2 AND 40),
    CONSTRAINT CK_OpenPlaySessions_Price CHECK (price >= 0)
);
GO

-- OPEN PLAY PARTICIPANTS
CREATE TABLE OpenPlayParticipants (
    session_id  INT           NOT NULL,
    user_id     INT           NOT NULL,
    games_won   TINYINT       NOT NULL CONSTRAINT DF_Participants_Won DEFAULT 0,
    games_lost  TINYINT       NOT NULL CONSTRAINT DF_Participants_Lost DEFAULT 0,
    joined_at   DATETIME2(0)  NOT NULL CONSTRAINT DF_Participants_Joined DEFAULT SYSDATETIME(),
    CONSTRAINT PK_OpenPlayParticipants PRIMARY KEY (session_id, user_id),
    CONSTRAINT FK_Participants_Sessions FOREIGN KEY (session_id) REFERENCES OpenPlaySessions (session_id) ON DELETE CASCADE,
    CONSTRAINT FK_Participants_Users FOREIGN KEY (user_id) REFERENCES Users (user_id)
);
GO

-- MENU ITEMS
CREATE TABLE MenuItems (
    menu_item_id  INT IDENTITY(1,1) NOT NULL,
    item_name     NVARCHAR(60)      NOT NULL,
    category      VARCHAR(10)       NOT NULL,
    CONSTRAINT PK_MenuItems PRIMARY KEY (menu_item_id),
    CONSTRAINT UQ_MenuItems_Name UNIQUE (item_name),
    CONSTRAINT CK_MenuItems_Category CHECK (category IN ('Coffee', 'Juice', 'Snack'))
);
GO

-- VENUE MENU ITEMS
CREATE TABLE VenueMenuItems (
    venue_id      INT           NOT NULL,
    menu_item_id  INT           NOT NULL,
    price         DECIMAL(8,2)  NOT NULL,
    CONSTRAINT PK_VenueMenuItems PRIMARY KEY (venue_id, menu_item_id),
    CONSTRAINT FK_VenueMenuItems_Venues FOREIGN KEY (venue_id) REFERENCES Venues (venue_id),
    CONSTRAINT FK_VenueMenuItems_MenuItems FOREIGN KEY (menu_item_id) REFERENCES MenuItems (menu_item_id),
    CONSTRAINT CK_VenueMenuItems_Price CHECK (price > 0)
);
GO

-- CONTACT MESSAGES
CREATE TABLE ContactMessages (
    message_id    INT IDENTITY(1,1) NOT NULL,
    sender_name   NVARCHAR(100)     NOT NULL,
    sender_email  NVARCHAR(100)     NOT NULL,
    message_text  NVARCHAR(1000)    NOT NULL,
    sent_at       DATETIME2(0)      NOT NULL CONSTRAINT DF_Messages_Sent DEFAULT SYSDATETIME(),
    CONSTRAINT PK_ContactMessages PRIMARY KEY (message_id)
);
GO

-- SEED CITIES
INSERT INTO Cities (city_name, province) VALUES
(N'Bacoor', N'Cavite'),
(N'Parañaque', N'Metro Manila'),
(N'Tagaytay', N'Cavite'),
(N'Cebu City', N'Cebu');
GO

-- SEED USERS
INSERT INTO Users (first_name, last_name, email, mobile, password_hash, user_role, skill_level) VALUES
(N'Liza', N'Ramos', N'manager@talbog.test', '09170000001', '$2y$10$NGxx4ebAWjLdZF4BNPdDseEY0/4wtapcbiarX4DMxd90XKcovBkQu', 'Manager', NULL),
(N'Miguel', N'Navarro', N'player@talbog.test', '09170000002', '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Intermediate'),
(N'Carla', N'Mendoza', N'carla@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Advanced'),
(N'Paolo', N'Garcia', N'paolo@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Beginner'),
(N'Bea', N'Villanueva', N'bea@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Intermediate'),
(N'Maria Concepcion', N'Evangelista-Buenaventura', N'concepcion@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Advanced'),
(N'Rico', N'Uy', N'rico@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Beginner'),
(N'Andrea', N'Lim', N'andrea@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Intermediate'),
(N'Josh', N'Tan', N'josh@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Beginner'),
(N'Trisha', N'Domingo', N'trisha@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Intermediate'),
(N'Kenji', N'Morales', N'kenji@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Intermediate'),
(N'Nina', N'Salazar', N'nina@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Beginner'),
(N'Gelo', N'Bautista', N'gelo@talbog.test', NULL, '$2y$10$0X4mQ29yI16vMKxWV8Plg.3z.2TPS8YuY0ldLbWI65yzztw8Ick7m', 'Player', 'Advanced');
GO

-- SEED VENUES
INSERT INTO Venues (venue_name, address, city_id, manager_id, description, open_time, close_time, photo) VALUES
(N'Talbog Bacoor', N'Molino Boulevard', 1, 1, N'Four outdoor courts that wake up before the sun. The morning crew is friendly until the score reaches 9-all.', '05:00', '22:00', 'venue-bacoor.jpg'),
(N'Talbog Parañaque', N'Doña Soledad Avenue', 2, 1, N'An indoor hall where the wind never picks a side. Made for rainy season and for late games after work.', '06:00', '22:00', 'venue-paranaque.jpg'),
(N'Talbog Tagaytay', N'Calamba Road', 3, 1, N'Three covered courts in cool ridge air. Legs last longer up here, and so do the rallies.', '07:00', '21:00', 'venue-tagaytay.jpg'),
(N'Talbog Cebu', N'Gorordo Avenue', 4, 1, N'Our Visayas home. Covered courts, loud doubles and a long paddle queue on weeknights.', '06:00', '21:00', 'venue-cebu.jpg');
GO

-- SEED COURTS
INSERT INTO Courts (venue_id, court_name, court_type, court_use, hourly_rate) VALUES
(1, N'Court 1', 'Outdoor', 'Rental', 280),
(1, N'Court 2', 'Outdoor', 'Rental', 280),
(1, N'Court 3', 'Outdoor', 'Open Play', 280),
(1, N'Court 4', 'Outdoor', 'Open Play', 280),
(2, N'Court 1', 'Indoor', 'Rental', 420),
(2, N'Court 2', 'Indoor', 'Rental', 420),
(2, N'Court 3', 'Indoor', 'Open Play', 420),
(2, N'Court 4', 'Indoor', 'Open Play', 420),
(3, N'Court 1', 'Covered', 'Rental', 380),
(3, N'Court 2', 'Covered', 'Rental', 380),
(3, N'Court 3', 'Covered', 'Open Play', 380),
(4, N'Court 1', 'Covered', 'Rental', 320),
(4, N'Court 2', 'Covered', 'Rental', 320),
(4, N'Court 3', 'Covered', 'Open Play', 320),
(4, N'Court 4', 'Covered', 'Closed', 320);
GO

-- SEED TIME SLOTS
INSERT INTO TimeSlots (slot_id, start_time, end_time) VALUES
(1, '05:00', '06:00'),
(2, '06:00', '07:00'),
(3, '07:00', '08:00'),
(4, '08:00', '09:00'),
(5, '09:00', '10:00'),
(6, '10:00', '11:00'),
(7, '11:00', '12:00'),
(8, '12:00', '13:00'),
(9, '13:00', '14:00'),
(10, '14:00', '15:00'),
(11, '15:00', '16:00'),
(12, '16:00', '17:00'),
(13, '17:00', '18:00'),
(14, '18:00', '19:00'),
(15, '19:00', '20:00'),
(16, '20:00', '21:00'),
(17, '21:00', '22:00');
GO

-- SEED BOOKINGS
DECLARE @today DATE = CAST(GETDATE() AS DATE);

INSERT INTO Bookings (court_id, user_id, slot_id, booking_date, booking_status) VALUES
(1, 2, 3, DATEADD(DAY, -10, @today), 'Completed'),
(5, 2, 14, DATEADD(DAY, -4, @today), 'Completed'),
(1, 2, 5, DATEADD(DAY, -2, @today), 'Cancelled'),
(1, 2, 4, DATEADD(DAY, 1, @today), 'Confirmed'),
(1, 3, 5, DATEADD(DAY, 1, @today), 'Confirmed'),
(1, 5, 13, DATEADD(DAY, 1, @today), 'Confirmed'),
(1, 8, 14, DATEADD(DAY, 1, @today), 'Confirmed'),
(1, 11, 15, DATEADD(DAY, 1, @today), 'Confirmed'),
(2, 4, 3, DATEADD(DAY, 1, @today), 'Confirmed'),
(5, 6, 15, DATEADD(DAY, 1, @today), 'Confirmed'),
(5, 2, 15, DATEADD(DAY, 4, @today), 'Confirmed'),
(6, 3, 10, DATEADD(DAY, 2, @today), 'Confirmed'),
(9, 5, 14, DATEADD(DAY, 2, @today), 'Confirmed'),
(12, 7, 12, DATEADD(DAY, 3, @today), 'Confirmed');
GO

-- SEED OPEN PLAY SESSIONS
DECLARE @today DATE = CAST(GETDATE() AS DATE);

INSERT INTO OpenPlaySessions (venue_id, session_name, skill_level, play_date, start_time, end_time, court_count, max_players, price) VALUES
(1, N'Bangon Rally', 'Mixed', DATEADD(DAY, -13, @today), '05:30', '08:30', 2, 16, 180),
(2, N'Soft Hands Morning', 'Mixed', DATEADD(DAY, -8, @today), '08:00', '11:00', 2, 16, 220),
(1, N'Third Shot Social', 'Mixed', DATEADD(DAY, -3, @today), '16:00', '19:00', 2, 16, 180),
(1, N'Bangon Rally', 'Mixed', DATEADD(DAY, 1, @today), '05:30', '08:30', 2, 16, 180),
(2, N'Soft Hands Morning', 'Mixed', DATEADD(DAY, 2, @today), '08:00', '11:00', 2, 16, 220),
(3, N'First Paddle Club', 'Beginner', DATEADD(DAY, 3, @today), '09:00', '11:30', 1, 8, 150),
(1, N'Third Shot Social', 'Mixed', DATEADD(DAY, 3, @today), '16:00', '19:00', 2, 16, 180),
(2, N'Kitchen Line Clash', 'Advanced', DATEADD(DAY, 4, @today), '19:00', '21:00', 1, 4, 320),
(4, N'Visayas Rally Night', 'Intermediate', DATEADD(DAY, 5, @today), '17:00', '20:00', 1, 8, 240),
(2, N'Reset and Attack', 'Intermediate', DATEADD(DAY, 6, @today), '18:00', '21:00', 2, 12, 260),
(3, N'Ridge Rotation', 'Mixed', DATEADD(DAY, 7, @today), '14:00', '17:00', 1, 8, 200),
(1, N'Bangon Rally', 'Mixed', DATEADD(DAY, 8, @today), '05:30', '08:30', 2, 16, 180),
(4, N'Visayas Rally Night', 'Intermediate', DATEADD(DAY, 12, @today), '17:00', '20:00', 1, 8, 240),
(1, N'Third Shot Social', 'Mixed', DATEADD(DAY, 17, @today), '16:00', '19:00', 2, 16, 180);
GO

-- SEED PLAYED GAMES
INSERT INTO OpenPlayParticipants (session_id, user_id, games_won, games_lost) VALUES
(1, 2, 5, 3),
(1, 3, 7, 1),
(1, 4, 2, 6),
(1, 5, 4, 4),
(1, 8, 6, 2),
(1, 9, 3, 5),
(1, 10, 4, 4),
(1, 7, 1, 7),
(2, 2, 4, 4),
(2, 3, 6, 2),
(2, 6, 7, 1),
(2, 11, 5, 3),
(2, 12, 3, 5),
(2, 13, 4, 4),
(2, 7, 1, 7),
(2, 9, 2, 6),
(3, 2, 6, 2),
(3, 5, 4, 4),
(3, 6, 5, 3),
(3, 4, 3, 5),
(3, 8, 5, 3),
(3, 10, 3, 5),
(3, 12, 4, 4),
(3, 11, 2, 6);
GO

-- SEED JOINED GAMES
INSERT INTO OpenPlayParticipants (session_id, user_id) VALUES
(4, 2),
(4, 4),
(4, 5),
(4, 7),
(4, 8),
(4, 9),
(4, 10),
(4, 11),
(4, 12),
(4, 3),
(4, 13),
(5, 3),
(5, 7),
(5, 9),
(5, 12),
(5, 13),
(6, 4),
(6, 7),
(6, 9),
(6, 12),
(6, 10),
(6, 5),
(7, 2),
(7, 6),
(7, 8),
(8, 3),
(8, 6),
(8, 13),
(8, 8),
(9, 5),
(9, 10),
(9, 11),
(10, 8),
(10, 11),
(10, 5),
(10, 10),
(10, 3);
GO

-- SEED MENU ITEMS
INSERT INTO MenuItems (item_name, category) VALUES
(N'Kapeng Barako', 'Coffee'),
(N'Iced Spanish Latte', 'Coffee'),
(N'Iced Calamansi Juice', 'Juice'),
(N'Mango Shake', 'Juice'),
(N'Fresh Buko Juice', 'Juice'),
(N'Turon', 'Snack'),
(N'Pandesal with Kesong Puti', 'Snack'),
(N'Ensaymada', 'Snack');
GO

-- SEED VENUE MENUS
INSERT INTO VenueMenuItems (venue_id, menu_item_id, price) VALUES
(1, 1, 80), (1, 2, 130), (1, 3, 70), (1, 4, 110), (1, 6, 45), (1, 7, 85),
(2, 1, 85), (2, 2, 140), (2, 3, 75), (2, 6, 50), (2, 8, 65),
(3, 1, 95), (3, 2, 150), (3, 4, 130), (3, 7, 95), (3, 8, 70),
(4, 1, 85), (4, 2, 135), (4, 4, 120), (4, 5, 65), (4, 6, 50);
GO

-- SEED CONTACT MESSAGES
INSERT INTO ContactMessages (sender_name, sender_email, message_text) VALUES
(N'Sample Visitor', N'visitor@talbog.test', N'Do you lend paddles to first-time players in Bacoor?'),
(N'Sample Group', N'group@talbog.test', N'We are ten officemates. Can we book two courts side by side on a Friday night?');
GO

PRINT 'The database is ready.';
GO
