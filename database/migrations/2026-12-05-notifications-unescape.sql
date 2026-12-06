-- B6: уведомления хранят «сырой» текст (без HTML-экранирования и без <strong>).
-- Раньше notification_fill() экранировал текст и заменял **x** на <strong>x</strong>
-- перед записью в БД. Разворачиваем уже сохранённые строки в исходный вид.
-- Порядок важен: &amp; разворачивается последним, иначе повторно экранированные
-- сущности развернутся не полностью.

UPDATE notifications SET message =
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(message,
    '<strong>','**'),'</strong>','**'),'&lt;','<'),'&gt;','>'),'&quot;','"'),'&#039;',''''),'&amp;','&')
WHERE message LIKE '%<strong>%' OR message LIKE '%&amp;%' OR message LIKE '%&#039;%'
   OR message LIKE '%&quot;%' OR message LIKE '%&lt;%' OR message LIKE '%&gt;%';
