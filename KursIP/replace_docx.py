import docx

def consolidate_runs(paragraph):
    # This is complex, let's just do a simple replace on the full paragraph text
    # and if it changes, we try to apply it back.
    # To preserve formatting, if the paragraph has only one run or we don't care 
    # about intra-paragraph formatting for that specific change, it's fine.
    pass

def replace_text_in_paragraph(paragraph, replacements):
    # First check if the paragraph text contains any of the target words
    original_text = paragraph.text
    needs_replace = False
    for old in replacements.keys():
        if old in original_text:
            needs_replace = True
            break
            
    if not needs_replace:
        return
        
    # If the word is fully contained within a single run, replace it there
    for run in paragraph.runs:
        for old, new in replacements.items():
            if old in run.text:
                run.text = run.text.replace(old, new)
                
    # Check if we missed any due to split runs
    new_text = paragraph.text
    missed = False
    for old in replacements.keys():
        if old in new_text:
            missed = True
            break
            
    if missed:
        # We have to rebuild the paragraph. We'll lose some intra-paragraph formatting,
        # but we preserve the overall paragraph style.
        full_text = paragraph.text
        for old, new in replacements.items():
            full_text = full_text.replace(old, new)
            
        # clear runs
        for i, run in enumerate(paragraph.runs):
            if i == 0:
                run.text = full_text
            else:
                run.text = ""

def process_doc(input_path, output_path):
    doc = docx.Document(input_path)
    
    replacements = {
        '«Carrier»': '«Luminary»',
        'Carrier': 'Luminary',
        'каршеринга': 'персонального блога',
        'Каршеринг': 'Персональный блог',
        'аренды автомобилей': 'написания и публикации статей',
        'аренды автомобиля': 'публикации статей',
        'бронирования': 'комментирования',
        'бронировании': 'добавлении комментариев',
        'Забронировать': 'Опубликовать',
        'забронировать': 'опубликовать',
        'Забронировано': 'Опубликовано',
        'Арендовать': 'Читать',
        'автомобиль': 'пост',
        'автомобили': 'посты',
        'автомобилей': 'постов',
        'машин': 'постов',
        'машину': 'пост',
        'машины': 'посты',
        'Автопарк': 'Блог',
        'автопарка': 'ленты постов',
        'поездки': 'статьи',
        'Node.js': 'PHP',
        'React': 'JavaScript',
        'PostgreSQL': 'MySQL',
        'Tailwind CSS': 'Vanilla CSS',
        'Express': 'встроенном PHP',
        'Vite': 'отдельных скриптов',
        'Single Page Application (SPA)': 'многостраничного приложения (MPA)',
        'parking_spots': 'settings',
        'cars': 'posts',
        'rentals': 'comments',
        'pgAdmin': 'phpMyAdmin',
        'ТЦ Азия Молл': 'настройках сайта',
        'ул. Токтогула, 125': 'панели администратора',
        'таймер аренды': 'счетчик лайков',
        'hourly_rate': 'like_count',
        'is_available': 'is_published',
        'BMW': 'Как изучить PHP',
        'bmw-m4.png': 'post-image.png',
        'марке': 'категории',
        'маркам': 'категориям',
        'Марка + Модель': 'Заголовок + Контент'
    }

    for p in doc.paragraphs:
        replace_text_in_paragraph(p, replacements)

    for table in doc.tables:
        for row in table.rows:
            for cell in row.cells:
                for p in cell.paragraphs:
                    replace_text_in_paragraph(p, replacements)

    doc.save(output_path)
    print("Document successfully processed and saved to", output_path)

if __name__ == '__main__':
    process_doc('Курсовой проект.docx', 'Курсовой проект - Блог.docx')
