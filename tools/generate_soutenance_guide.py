from pathlib import Path

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Inches, Pt, RGBColor


ROOT = Path(__file__).resolve().parents[1]
OUTPUT = ROOT / "GUIDE_SOUTENANCE_PLATEFORME_VDDU.docx"

BLUE = RGBColor(46, 116, 181)
DARK_BLUE = RGBColor(31, 77, 120)
NAVY = RGBColor(11, 37, 69)
MUTED = RGBColor(92, 102, 112)
LIGHT_BLUE = "E8EEF5"
LIGHT_GRAY = "F2F4F7"
WHITE = "FFFFFF"


def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_margins(cell, top=80, start=120, bottom=80, end=120):
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for margin, value in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = tc_mar.find(qn(f"w:{margin}"))
        if node is None:
            node = OxmlElement(f"w:{margin}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(value))
        node.set(qn("w:type"), "dxa")


def set_table_width(table, widths):
    table.alignment = WD_TABLE_ALIGNMENT.LEFT
    table.autofit = False
    tbl_pr = table._tbl.tblPr

    tbl_w = tbl_pr.find(qn("w:tblW"))
    if tbl_w is None:
        tbl_w = OxmlElement("w:tblW")
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:w"), str(sum(widths)))
    tbl_w.set(qn("w:type"), "dxa")

    tbl_ind = tbl_pr.find(qn("w:tblInd"))
    if tbl_ind is None:
        tbl_ind = OxmlElement("w:tblInd")
        tbl_pr.append(tbl_ind)
    tbl_ind.set(qn("w:w"), "120")
    tbl_ind.set(qn("w:type"), "dxa")

    grid = table._tbl.tblGrid
    if grid is None:
        grid = OxmlElement("w:tblGrid")
        table._tbl.insert(0, grid)
    for child in list(grid):
        grid.remove(child)
    for width in widths:
        col = OxmlElement("w:gridCol")
        col.set(qn("w:w"), str(width))
        grid.append(col)

    for row in table.rows:
        for idx, cell in enumerate(row.cells):
            cell.width = Inches(widths[idx] / 1440)
            tc_pr = cell._tc.get_or_add_tcPr()
            tc_w = tc_pr.find(qn("w:tcW"))
            if tc_w is None:
                tc_w = OxmlElement("w:tcW")
                tc_pr.append(tc_w)
            tc_w.set(qn("w:w"), str(widths[idx]))
            tc_w.set(qn("w:type"), "dxa")
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            set_cell_margins(cell)


def mark_first_row_as_header(table):
    if not table.rows:
        return
    tr_pr = table.rows[0]._tr.get_or_add_trPr()
    tbl_header = tr_pr.find(qn("w:tblHeader"))
    if tbl_header is None:
        tbl_header = OxmlElement("w:tblHeader")
        tr_pr.append(tbl_header)
    tbl_header.set(qn("w:val"), "true")


def set_run_font(run, name="Calibri", size=None, color=None, bold=None, italic=None):
    run.font.name = name
    run._element.rPr.rFonts.set(qn("w:ascii"), name)
    run._element.rPr.rFonts.set(qn("w:hAnsi"), name)
    if size is not None:
        run.font.size = Pt(size)
    if color is not None:
        run.font.color.rgb = color
    if bold is not None:
        run.bold = bold
    if italic is not None:
        run.italic = italic


def style_document(doc):
    section = doc.sections[0]
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)
    section.header_distance = Inches(0.492)
    section.footer_distance = Inches(0.492)

    normal = doc.styles["Normal"]
    normal.font.name = "Calibri"
    normal._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    normal.font.size = Pt(11)
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.25

    for style_name, size, color, before, after in [
        ("Heading 1", 16, BLUE, 18, 10),
        ("Heading 2", 13, BLUE, 14, 7),
        ("Heading 3", 12, DARK_BLUE, 10, 5),
    ]:
        style = doc.styles[style_name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(size)
        style.font.color.rgb = color
        style.font.bold = True
        style.paragraph_format.space_before = Pt(before)
        style.paragraph_format.space_after = Pt(after)
        style.paragraph_format.keep_with_next = True

    for style_name in ["List Bullet", "List Number"]:
        style = doc.styles[style_name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(11)
        style.paragraph_format.space_after = Pt(4)
        style.paragraph_format.line_spacing = 1.25

    footer = section.footer.paragraphs[0]
    footer.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    run = footer.add_run("Guide de soutenance - Plateforme de gestion et suivi des diplomes")
    set_run_font(run, size=9, color=MUTED)


def add_title_page(doc):
    for _ in range(3):
        doc.add_paragraph()
    kicker = doc.add_paragraph()
    kicker.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = kicker.add_run("Guide de soutenance")
    set_run_font(run, size=12, color=BLUE, bold=True)

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    title.paragraph_format.space_after = Pt(8)
    run = title.add_run("Plateforme de gestion et suivi des diplomes")
    set_run_font(run, size=28, color=NAVY, bold=True)

    subtitle = doc.add_paragraph()
    subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
    subtitle.paragraph_format.space_after = Pt(24)
    run = subtitle.add_run("Support pour expliquer le projet pendant la soutenance")
    set_run_font(run, size=14, color=MUTED)

    meta = doc.add_table(rows=4, cols=2)
    meta.style = "Table Grid"
    widths = [2300, 7060]
    set_table_width(meta, widths)
    rows = [
        ("Projet", "Application web de gestion du cycle de validation des diplomes universitaires"),
        ("Etablissement", "Universite Hassan 1er"),
        ("Objectif", "Centraliser le suivi des diplomes, tracer les etapes et adapter les actions selon le role connecte"),
        ("A utiliser comme", "Fiche de preparation orale, support de revision et base pour la demonstration"),
    ]
    for row, (label, value) in zip(meta.rows, rows):
        set_cell_shading(row.cells[0], LIGHT_BLUE)
        p = row.cells[0].paragraphs[0]
        p.runs.clear()
        set_run_font(p.add_run(label), bold=True, color=NAVY)
        p = row.cells[1].paragraphs[0]
        p.runs.clear()
        set_run_font(p.add_run(value), color=RGBColor(30, 30, 30))
    mark_first_row_as_header(meta)

    doc.add_paragraph()
    callout = doc.add_table(rows=1, cols=1)
    callout.style = "Table Grid"
    set_table_width(callout, [9360])
    set_cell_shading(callout.cell(0, 0), LIGHT_GRAY)
    mark_first_row_as_header(callout)
    p = callout.cell(0, 0).paragraphs[0]
    p.paragraph_format.space_after = Pt(0)
    run = p.add_run(
        "Phrase d'ouverture possible : "
        "Mon projet consiste a mettre en place une plateforme web qui permet de suivre un diplome "
        "depuis son import initial jusqu'a sa remise a l'etudiant, tout en respectant les responsabilites "
        "de chaque acteur administratif."
    )
    set_run_font(run, size=11, color=NAVY, bold=True)

    doc.add_page_break()


def add_heading(doc, text, level=1):
    return doc.add_heading(text, level=level)


def add_bullets(doc, items):
    for item in items:
        p = doc.add_paragraph(style="List Bullet")
        p.add_run(item)


def add_numbers(doc, items):
    for item in items:
        p = doc.add_paragraph(style="List Number")
        p.add_run(item)


def add_label_detail_table(doc, rows, widths=(2600, 6760), header=None):
    table = doc.add_table(rows=1 if header else 0, cols=2)
    table.style = "Table Grid"
    if header:
        row = table.rows[0]
        row.cells[0].text = header[0]
        row.cells[1].text = header[1]
        for cell in row.cells:
            set_cell_shading(cell, LIGHT_BLUE)
            for run in cell.paragraphs[0].runs:
                set_run_font(run, bold=True, color=NAVY)
    for label, detail in rows:
        row = table.add_row()
        row.cells[0].text = label
        row.cells[1].text = detail
        set_cell_shading(row.cells[0], LIGHT_GRAY)
        for run in row.cells[0].paragraphs[0].runs:
            set_run_font(run, bold=True, color=NAVY)
    set_table_width(table, list(widths))
    mark_first_row_as_header(table)
    return table


def add_three_col_table(doc, headers, rows, widths):
    table = doc.add_table(rows=1, cols=3)
    table.style = "Table Grid"
    for idx, header in enumerate(headers):
        cell = table.rows[0].cells[idx]
        cell.text = header
        set_cell_shading(cell, LIGHT_BLUE)
        for run in cell.paragraphs[0].runs:
            set_run_font(run, bold=True, color=NAVY)
    for values in rows:
        row = table.add_row()
        for idx, value in enumerate(values):
            row.cells[idx].text = value
    set_table_width(table, widths)
    mark_first_row_as_header(table)
    return table


def add_intro_sections(doc):
    add_heading(doc, "1. Comment presenter le projet en quelques minutes", 1)
    doc.add_paragraph(
        "L'objectif de cette partie est de commencer par le besoin avant de parler de technique. "
        "Il faut montrer que la plateforme repond a un probleme concret : le suivi administratif des diplomes "
        "implique plusieurs acteurs, plusieurs validations et un risque de perte d'information si le processus "
        "n'est pas centralise."
    )

    add_heading(doc, "Pitch court a apprendre", 2)
    doc.add_paragraph(
        "La plateforme permet de gerer le cycle de vie des diplomes universitaires. Elle centralise les donnees "
        "des etudiants et des diplomes, automatise le passage d'un statut a un autre, limite les actions selon le "
        "role de l'utilisateur et conserve un historique complet de chaque decision."
    )

    add_heading(doc, "Plan oral conseille", 2)
    add_numbers(
        doc,
        [
            "Presenter le contexte et le probleme a resoudre.",
            "Presenter la solution globale : une application web avec plusieurs espaces utilisateurs.",
            "Expliquer les roles : etudiant, agent scolarite, doyen, agent presidence, president et supadmyn.",
            "Montrer le workflow d'un diplome, de l'import jusqu'a la remise a l'etudiant.",
            "Presenter les modules importants : tableaux de bord, gestion des diplomes, import Excel/CSV, utilisateurs, historique.",
            "Terminer par les choix techniques, les tests et les ameliorations possibles.",
        ],
    )


def add_functional_sections(doc):
    add_heading(doc, "2. Objectif general de la plateforme", 1)
    add_label_detail_table(
        doc,
        [
            ("Probleme traite", "Le suivi des diplomes passe par plusieurs services. Sans outil centralise, il devient difficile de savoir ou se trouve un diplome, qui doit agir et quelle etape a deja ete faite."),
            ("Solution apportee", "Une application web qui organise les diplomes par statut, par etablissement, par universite et par role utilisateur."),
            ("Valeur ajoutee", "Traçabilite, reduction des erreurs, meilleure visibilite sur les dossiers, consultation simple pour l'etudiant et pilotage global pour l'administration."),
        ],
        header=("Element", "Explication a donner"),
    )

    add_heading(doc, "3. Les utilisateurs et leurs responsabilites", 1)
    add_three_col_table(
        doc,
        ["Role", "Ce qu'il voit", "Ce qu'il peut faire"],
        [
            ("Etudiant", "Son espace personnel et l'etat de ses diplomes.", "Consulter les informations et suivre la disponibilite du diplome."),
            ("Agent scolarite", "Les diplomes de son etablissement.", "Verifier, corriger, transmettre au doyen, rendre disponible et confirmer la remise."),
            ("Doyen / Directeur", "Les diplomes transmis par la scolarite.", "Signer, renvoyer pour correction ou transmettre a la presidence."),
            ("Agent presidence", "Les diplomes des etablissements de son universite.", "Receptionner, verifier, renvoyer ou envoyer les diplomes signes aux etablissements."),
            ("President", "Les diplomes en attente de signature president.", "Signer puis transmettre a l'agent de presidence."),
            ("Supadmyn", "Vue globale de la plateforme.", "Administrer les utilisateurs, les affectations, les imports et les donnees globales."),
        ],
        [1700, 3300, 4860],
    )

    add_heading(doc, "4. Workflow principal d'un diplome", 1)
    doc.add_paragraph(
        "Le coeur de la plateforme est le workflow. Chaque action change le statut du diplome et ajoute une ligne dans l'historique. "
        "Cela permet de savoir qui a fait quoi, a quelle date et pour quelle raison lorsqu'un dossier est renvoye."
    )
    add_numbers(
        doc,
        [
            "Import du diplome par le super administrateur ou l'administration.",
            "Verification par l'agent de scolarite de l'etablissement.",
            "Transmission au doyen ou directeur pour signature.",
            "Signature du doyen puis transmission a la presidence.",
            "Reception et verification par l'agent de presidence.",
            "Signature par le president.",
            "Retour vers la scolarite.",
            "Mise a disposition du diplome.",
            "Remise finale a l'etudiant.",
        ],
    )

    add_heading(doc, "Phrase utile pour expliquer le workflow", 2)
    doc.add_paragraph(
        "Le diplome n'avance pas librement dans l'application. Chaque statut autorise seulement certaines actions, et ces actions dependent du role connecte. "
        "Par exemple, un agent de scolarite ne peut pas signer a la place du doyen, et un etudiant ne peut consulter que ses propres diplomes."
    )


def add_modules_sections(doc):
    add_heading(doc, "5. Modules a montrer pendant la demonstration", 1)
    add_three_col_table(
        doc,
        ["Ecran", "Ce qu'il faut montrer", "Message oral"],
        [
            ("Page d'accueil", "Nom de la plateforme, objectif, acces connexion.", "Je commence par presenter l'identite de l'application et son objectif principal."),
            ("Connexion", "Authentification par email et mot de passe.", "Chaque utilisateur accede a un espace adapte a son role."),
            ("Tableau de bord", "Statistiques, priorites, graphiques.", "Le tableau de bord donne une vue rapide des dossiers importants."),
            ("Gestion des diplomes", "Tableau, filtres, recherche, actions.", "C'est ici que les acteurs traitent les diplomes selon leur niveau de responsabilite."),
            ("Historique", "Statuts successifs, acteur, date, motif.", "Chaque changement est conserve pour assurer la traçabilite."),
            ("Import Excel/CSV", "Modele, previsualisation, validation, rapport d'erreurs.", "L'import evite la saisie manuelle et controle les donnees avant insertion."),
            ("Gestion utilisateurs", "Roles, statut du compte, affectations.", "Le supadmyn organise les comptes et rattache les acteurs aux structures."),
            ("Espace etudiant", "Consultation du diplome et de son statut.", "L'etudiant suit son diplome sans intervenir dans le workflow administratif."),
        ],
        [1900, 3500, 3960],
    )

    add_heading(doc, "6. Captures d'ecran recommandees pour le rapport", 1)
    add_label_detail_table(
        doc,
        [
            ("Figure 1", "Page d'accueil de la plateforme de gestion et suivi des diplomes."),
            ("Figure 2", "Interface d'authentification des utilisateurs."),
            ("Figure 3", "Tableau de bord global avec statistiques de suivi."),
            ("Figure 4", "Liste des diplomes avec filtres, recherche et actions."),
            ("Figure 5", "Historique d'un diplome et traçabilite des changements de statut."),
            ("Figure 6", "Interface d'import Excel/CSV avec previsualisation des donnees."),
            ("Figure 7", "Module d'administration des utilisateurs et des roles."),
            ("Figure 8", "Espace etudiant de consultation de l'etat du diplome."),
        ],
        widths=(1600, 7760),
        header=("Libelle", "Capture a inserer"),
    )


def add_technical_sections(doc):
    add_heading(doc, "7. Explication technique simple", 1)
    doc.add_paragraph(
        "Pour la partie technique, l'idee n'est pas de lire le code. Il faut plutot montrer que l'application est organisee, securisee et maintenable."
    )
    add_label_detail_table(
        doc,
        [
            ("Back-end", "Laravel, avec des routes, des controleurs, des modeles Eloquent, des services metier et des migrations de base de donnees."),
            ("Front-end", "Interface basee sur Bootstrap/Stisla pour garder une presentation uniforme et adaptee a une application administrative."),
            ("Graphiques", "Chart.js pour afficher les statistiques des tableaux de bord."),
            ("Imports / exports", "Laravel Excel et PhpSpreadsheet pour lire les fichiers Excel/CSV, previsualiser les donnees et exporter les listes."),
            ("Securite", "Authentification Laravel, middleware par role, autorisations par etablissement ou universite, validation des formulaires."),
            ("Traçabilite", "Historique des statuts avec acteur, date, commentaires et motif de rejet lorsque necessaire."),
        ],
        header=("Partie", "Explication"),
    )

    add_heading(doc, "Choix d'uniformisation de l'interface", 2)
    doc.add_paragraph(
        "Le projet a ete uniformise autour de Bootstrap/Stisla. Tailwind CSS et Alpine.js, qui provenaient surtout du squelette initial Laravel Breeze, "
        "ont ete retires afin d'eviter le melange de plusieurs logiques d'interface. Ce choix facilite la maintenance, renforce la coherence visuelle et "
        "convient mieux a une application administrative composee de tableaux, formulaires, filtres et tableaux de bord."
    )

    add_heading(doc, "8. Points forts a valoriser", 1)
    add_bullets(
        doc,
        [
            "Gestion par role : chaque acteur ne voit que ce qui le concerne.",
            "Workflow controle : les actions possibles dependent du statut courant du diplome.",
            "Traçabilite : chaque changement de statut est enregistre dans un historique.",
            "Import securise : les fichiers sont previsualises et valides avant confirmation.",
            "Filtres et tableaux dynamiques : recherche plus rapide dans les diplomes et les utilisateurs.",
            "Tableaux de bord : visualisation des priorites et des volumes de dossiers.",
            "Architecture Laravel claire : separation entre controleurs, services, modeles et vues.",
        ],
    )


def add_demo_and_questions(doc):
    add_heading(doc, "9. Scenario de demonstration conseille", 1)
    add_numbers(
        doc,
        [
            "Ouvrir la page d'accueil et rappeler l'objectif de la plateforme.",
            "Se connecter avec un compte de demonstration.",
            "Montrer le tableau de bord du role connecte : statistiques, priorites et graphiques.",
            "Aller dans la gestion des diplomes et utiliser un filtre par statut.",
            "Ouvrir un diplome et montrer son historique.",
            "Expliquer une transition de statut, par exemple verification ou signature.",
            "Montrer l'import Excel/CSV et expliquer la previsualisation avant validation.",
            "Terminer par la gestion des utilisateurs et des roles.",
        ],
    )

    add_heading(doc, "10. Questions probables du jury et reponses possibles", 1)
    qa = [
        ("Pourquoi avoir choisi Laravel ?", "Laravel offre une structure claire, l'authentification, les migrations, les middlewares et Eloquent. Cela m'a permis de construire une application robuste en separant bien les responsabilites."),
        ("Comment garantissez-vous que chaque role agit seulement sur son perimetre ?", "J'utilise des middlewares par role et un service d'autorisation. Par exemple, un doyen ne peut agir que sur les diplomes de son etablissement, et un president uniquement sur les diplomes de son universite."),
        ("Pourquoi avoir retire Tailwind CSS et Alpine.js ?", "Pour uniformiser l'interface autour de Bootstrap/Stisla, deja majoritaire dans le projet. Cela reduit les doublons, simplifie la maintenance et rend l'application plus coherente visuellement."),
        ("Comment l'application gere-t-elle les erreurs d'import ?", "Le fichier est d'abord previsualise. Les lignes invalides sont detectees, les doublons sont signales et un rapport d'erreurs peut etre genere avant l'import final."),
        ("Quel est l'interet de l'historique des statuts ?", "Il assure la traçabilite. On peut retrouver la date, l'acteur et le statut correspondant a chaque etape du diplome."),
        ("Quelles ameliorations sont possibles ?", "Ajouter des notifications plus avancees, une verification publique par code, des statistiques supplementaires, une meilleure gestion des documents joints et un module d'audit plus complet."),
    ]
    add_label_detail_table(doc, qa, widths=(3000, 6360), header=("Question", "Reponse possible"))

    add_heading(doc, "11. Conclusion orale possible", 1)
    doc.add_paragraph(
        "Pour conclure, cette plateforme repond a un besoin administratif precis : suivre les diplomes de maniere claire, securisee et traçable. "
        "Elle permet a chaque acteur d'intervenir au bon moment, limite les erreurs de traitement et donne une vision globale de l'avancement des dossiers. "
        "Le projet m'a permis de mettre en pratique Laravel, la gestion des roles, les imports Excel, les tableaux dynamiques, les statistiques et la conception d'une interface administrative coherente."
    )

    add_heading(doc, "Fiche memoire ultra-courte", 1)
    add_bullets(
        doc,
        [
            "Besoin : centraliser et tracer le suivi des diplomes.",
            "Solution : application web Laravel avec espaces par role.",
            "Coeur metier : workflow de statuts controle par les autorisations.",
            "Modules : dashboard, gestion diplomes, historique, import Excel, utilisateurs, espace etudiant.",
            "Points forts : traçabilite, securite, filtres, statistiques, uniformisation Bootstrap/Stisla.",
            "Ouverture : notifications, audit, verification publique, pieces jointes.",
        ],
    )


def main():
    doc = Document()
    style_document(doc)
    add_title_page(doc)
    add_intro_sections(doc)
    add_functional_sections(doc)
    add_modules_sections(doc)
    add_technical_sections(doc)
    add_demo_and_questions(doc)

    for paragraph in doc.paragraphs:
        paragraph.paragraph_format.widow_control = True

    doc.core_properties.title = "Guide de soutenance - Plateforme de gestion et suivi des diplomes"
    doc.core_properties.subject = "Support oral de presentation de la plateforme VDDU"
    doc.core_properties.author = "Codex"
    doc.save(OUTPUT)
    print(OUTPUT)


if __name__ == "__main__":
    main()
