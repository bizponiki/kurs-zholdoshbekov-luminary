import os

# Find the file that starts with 
for file in os.listdir('.'):
    if file.endswith('.docx') and 'Курсовой' not in file:
        os.rename(file, 'Курсовой проект - Блог.docx')
        print("Renamed", file, "to Курсовой проект - Блог.docx")
