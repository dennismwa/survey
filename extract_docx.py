# -*- coding: utf-8 -*-
import sys
sys.stdout.reconfigure(encoding='utf-8')
try:
    from docx import Document
    doc = Document('Questionnaire_Drivers.docx')
    for p in doc.paragraphs:
        print(p.text)
    for table in doc.tables:
        for row in table.rows:
            for cell in row.cells:
                print(cell.text)
except Exception as e:
    print('Error:', str(e), file=sys.stderr)
