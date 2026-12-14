# పిల్లల కథలు (kids' stories)

Retellings in simple, spoken Telugu of public-domain tales: Panchatantra (c. 300 BCE), Hitopadesha
(c. 12th century), Aesop's fables (c. 6th century BCE) and Telugu folk tales such as Tenali Ramakrishna.
The plots are ancient and free to use; the Telugu wording is our own. Nothing is copied from a modern
book, magazine (Chandamama, Balamitra), TV show or website: those versions are under copyright.

**Every story needs a read by a native speaker (a parent or teacher) before it is published:**
the wording should sound natural to a child, not bookish.

## Shortlist: the 20 stories most retold to children

Picked by how often they appear across Telugu and English children's collections, and by fit for
children: a clear moral, no frightening or cruel ending.

| # | కథ | Source | Level | నీతి | Status |
|---|---|---|---|---|---|
| 1 | దాహం వేసిన కాకి (thirsty crow) | Aesop | 1 | ఆలోచిస్తే దారి దొరుకుతుంది | batch 1 |
| 2 | కుందేలు – తాబేలు (hare and tortoise) | Aesop | 1 | నెమ్మదిగా అయినా ఆగకుండా | batch 1 |
| 3 | నక్క – ద్రాక్ష పళ్ళు (fox and grapes) | Aesop | 1 | అందనిది చెడ్డదనకూడదు | |
| 4 | అత్యాశ కుక్క (dog and its reflection) | Aesop / Panchatantra | 1 | అత్యాశ నష్టం | |
| 5 | చీమ – మిడత (ant and grasshopper) | Aesop | 1 | ముందుచూపు | |
| 6 | సింహం – ఎలుక (lion and mouse) | Aesop | 1 | చిన్నవాళ్ళూ సాయం చేయగలరు | |
| 7 | తోడేలు వచ్చింది! (boy who cried wolf) | Aesop | 1 | అబద్ధం చెప్పకూడదు | |
| 8 | కోతి – మొసలి (monkey and crocodile) | Panchatantra | 2 | ఆపదలో తెలివి | batch 1 |
| 9 | తెలివైన కుందేలు (lion and the hare) | Panchatantra | 2 | బలం కంటే బుద్ధి గొప్పది | batch 1 |
| 10 | రెండు పిల్లులు – కోతి (two cats and the monkey) | folk | 2 | గొడవ పడితే మూడోవాడికి లాభం | |
| 11 | టోపీల వ్యాపారి – కోతులు (cap seller) | folk | 2 | ఉపాయం | |
| 12 | బంగారు గుడ్డు బాతు (goose with golden eggs) | Aesop | 2 | అత్యాశ | |
| 13 | వాగుడుకాయ తాబేలు (talkative tortoise) | Panchatantra | 2 | సమయానికి మౌనం | |
| 14 | ఏనుగు – ఎలుకలు (elephants and mice) | Panchatantra | 2 | చిన్నవాళ్ళ స్నేహం | |
| 15 | పావురాలు – ఎలుక (doves and the net) | Panchatantra / Hitopadesha | 3 | ఐకమత్యమే బలం | batch 1 |
| 16 | తెనాలి రామకృష్ణుడు – దొంగలు (thieves water the garden) | Telugu folk | 3 | భయం కాదు, తెలివి | batch 1 |
| 17 | నీలి నక్క (the blue jackal) | Panchatantra | 3 | వేషం ఎక్కువ రోజులు దాగదు | |
| 18 | నలుగురు స్నేహితులు (crow, mouse, tortoise, deer) | Panchatantra | 3 | స్నేహం | |
| 19 | ఏనుగు – పిచ్చుక (sparrow and the elephant) | Panchatantra | 3 | కలిసి పనిచేస్తే గెలుపు | |
| 20 | తెనాలి రామకృష్ణుడు – పిల్లి, పాలు (the cat that would not drink milk) | Telugu folk | 3 | తెలివి | |

### Left out on purpose

- కొంగ – ఎండ్రకాయ (crane and crab): ends with the crab cutting off the crane's head; too violent for young children.
- బ్రాహ్మణుడు – ముంగిస (the mongoose): the faithful mongoose is killed by mistake; too sad for this age.
- కోతి – పిచ్చుక గూడు (the monkey and the sparrow): the moral is "don't advise fools"; not one to teach small children.
- Vikram–Betaal, Chandamama and Balamitra stories, TV versions of Tenali Rama and Akbar–Birbal: the old tales
  are free, but the well-known modern versions are copyrighted, and Vikram–Betaal is for older readers.

## Batches

| File | What | Stories |
|---|---|---|
| batch-1.md | first six (Aesop, Panchatantra, Tenali) | 6 |
| batch-2.md | పంచతంత్రం 1 · మిత్రభేదం | 12 |
| batch-3.md | పంచతంత్రం 2 · మిత్రలాభం | 5 |
| batch-4.md | పంచతంత్రం 3 · కాకోలూకీయం | 10 |
| batch-5.md | పంచతంత్రం 4 · లబ్ధప్రణాశం | 3 |
| batch-6.md | పంచతంత్రం 5 · అపరీక్షితకారకం | 6 |

The full Panchatantra list, with what was left out and why, is in `panchatantram.md`.
Panchatantra stories carry the tags పంచతంత్రం and their part, and `order:` (custom field
`tb_story_order`), which sets their place in the part's reading order on the site.

## How to add a batch to the site (as drafts)

1. `python3 tools/stories/make_wxr.py content/kids-stories/batch-1.md` writes `batch-1-drafts.xml` next to it.
2. In wp-admin: **Tools → Import → WordPress → Run Importer**, choose `batch-1-drafts.xml`.
   Under "Assign authors", pick your own account. Leave "Download attachments" unticked (there are none).
3. The stories arrive as **drafts** in category కథలు with their level tag. Nothing is public yet.
4. Read each one (Posts → filter "Drafts"), fix the wording, then **Publish**.
   Importing the same file twice is safe: WordPress skips posts that already exist.

## Re-importing

Import each batch **once**. Stories made before December 14, 2026 (batches 1–6) were imported with
the import-day date, so importing those files again adds a second copy of every story. If that
happens, open Posts in wp-admin: a notice offers to move the newer copies to the Trash.
From now on `make_wxr.py` gives every story a fixed date, so WordPress skips a story it already has.
