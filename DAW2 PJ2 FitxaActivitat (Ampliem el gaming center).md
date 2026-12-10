OBJECTIUS 

Millorar les funcionalitats del projecte 01 per a que permeti reservar l'accès a mòduls de llocs de manera anticipada a la data d’ocupació i tenir opcions d’administració de les dades (usuaris, recursos,..) des de l’aplicació. 

 TEMPORITZACIÓ

30h Desenvolupament individual amb support del professor

2h Validació individual (desenvolupament per part de l'alumne)

 ORGANITZACIÓ DE L’ESPAI

**Metodologia:** Desenvolupament autònom.

**Agrupació d'alumnes**:Individual.

 DESCRIPCIÓ DE L’ACTIVITAT

**AMPLIACIÓ** **DEL PRODUCTE 1**

A partir del **projecte 01** que vas realitzar amb el teu grup, es demana incloure: 

- L’administrador ha de poder fer el manteniment tant d’usuaris (personal del local) com de recursos mitjançant:

  - Una opció de fer un CRUD (funcionalitat per l’administrador de la web) d’usuaris (personal del local) amb rols com *gamemasters*, *gerent*, *personal* *manteniment*, etc... 

**IMPORTANT**: No es poden "deshabilitar" usuaris, s'han d'eliminar.

  - Una opció de fer un CRUD (funcionalitat per l’administrador de la web) de recursos tals com sales, mòduls i llocs de jocs.

**IMPORTANT**: Cal disposar de l’opció d’associar una imatge (i canviar-la) a cada sala per part de l’administrador.

  - Les opcions de canvis (UPDATE) s'han de poder confirmar mitjançant sweetAlerts.

  - Les dades mostrades als CRUD s'han de poder filtrar per més d'un camp de forma sumativa.

- S'incorporarà la possibilitat de reservar un recurs (funcionalitat pels *gamemasters*) en un dia i una franja horaria específics, verificant la seva viabilitat.

Una "reserva" s'ha de visualitzar com a "ocupació" quan el gamemaster  consulta el seu estat a dintre de la franja horaria per la qual s'havia reservat.

- S'ha d'adequar l'historial a les noves especificacions de l'aplicació.

- S'han de poder adequar els mòduls a les necessitats especifiques dels clients afegint i treient *llocs de joc* a mòduls de forma dinàmica a voluntat, però tenint en compte que no s'*spawnean* del no res. S'han de tenir inventariats tots els llocs de joc de forma que es puguin intercanviar doncs no es podrà afegir un recurs si no existeix.

- S'ha de tenir en compte que un lloc de joc d'un mòdul es pot espatllar i per tant el personal de manteniment l'haurà de retirar temporalment "de producció" fins que torni a estar operatiu. Moment en el qual es podrà tornar a posar en qualsevol mòdul que ho necessiti.

**Requisits previs abans de prémer "Gravar"**

**Format i ubicació del lliurament:** El vídeo s'ha d'entregar en l'activitat del Moodle en format `.``mp4` i desar-lo també dins de la carpeta `\videoexposicio` del repositori privat de GitHub `CognomNom_DAW2_PJ2_Ampliem_GamingCenter`. 

**Dades de prova carregades:** La base de dades (desada a la ubicació  `\sql``\db_pj2_ampliem_gamingCenter.sql``)` s'ha d'omplir prèviament amb un joc de dades complet i variat (sales, mòduls, llocs de joc, usuaris amb diferents rols, reserves i històric d'ocupacions) que permetin veure adequadament les funcionalitats demanades posteriorment . 

**IMPORTANT:** No s'ha d'ensenyar primer tota l'aplicació funcionant i després tot el codi per separat. S'ha de seguir **estrictament** pas a pas el guió mostrat a continuació, **gravat** **en una única** **"toma"**, sense edicions posteriors i **anar MARCANT cada pas que es realitza**.

S'ha d'incorporar "en petit" la imatge de la càmara on s'ha de veure l'alumne explicant els punts a tractar SENSE INTERFERIR AMB EL CONTINGUT de la exposició. Pots moure aquesta "finestra" dinàmicament per evitar que tapi elements importants de la exposició. 

**Tota la gravació s'ha de fer en una única** **"toma", simulant una exposició presencial convencional.** ****

**DESGLOSSAMENT PER MÒDULS**

**Desplegament d'aplicacions web**  

- S'ha d'utilitzar un repositori nou propi compartit amb el professorat i penjar el codi, com a mínim un cop diariament, al principi i/o tancament del dia..

- S'ha d'utilitzar un fitxer README a l'arrel del projecte on especificar el projecte (informació, funcionament de la aplicació web per fer proves, etc.).

**Gestió de bases de dades** 

Ampliar la base de dades segons calgui segons les noves funcionalitats, omplir-la amb dades i dissenyar les consultes adequades. 

**Disseny d'interfícies web** 

Es demana fer un mockup del lloc web actualitzat amb les noves funcionalitats. El lloc web ha de fer servir un full d'estils i ser tot homogeni, adequat a la temàtica del negoci i responsive per una correcta visualització tant a desktop com a mòbil.

**Desenvolupament web en entorn client**

Utilització de JS per realitzar accions dinàmiques sobre una mateixa pàgina. Validació correcte de formularis en client en els casos on sigui adeqüat i SweetAlerts.  

**Desenvolupament web en entorn servidor**

- Validació de formularis en servidor en els casos on sigui adeqüat. 

- Connexió amb la BBDD (**PDO**), execució de les consultes de selecció (ex: filtres de cerca) per mostrar les dades i les consultes de modificació. 

- Fer ús de sessions.

**Ús de la IA**

El **codi** ha d’estar correctament **comentat i explicat amb les vostres paraules**, penalitzant els comentaris genèrics auto generats o els desenvolupaments que no siguin propis.

L’**ús inadequat d’IA**, si no s’utilitza per aprendre com es fa una “feature” segons el que s’ha explicat a classe o es demana a l’enunciat, sinó per generar directament el producte a lliurar o fent **copy/paste** de codi generat per IA, entre altres casos no adequats per al procés d’aprenentatge, **serà penalitzat**.

**Lliurament**

Es pujarà el codi a un repositori **privat** de GitHub col·laboratiu compartit amb el professor. El nom del repositori seguirà l'estructura de nom:

`CognomNom_DAW2_PJ2``_Ampliem``_GamingCenter`. 

A l'arrel del repositori cal incloure:

- Una carpeta “**\sql**” que contengui el fitxer SQL amb la base de dades (`db_pj2_ampliem_gamingCenter.sql`). HA D’INCLOURE TOTES LES DADES DE PROVA QUE HEU INTRODUIT PER COMPROVAR EL FUNCIONAMENT. Es valorarà negativament una activitat sense dades de sales i reserves variades per fer les proves de funcionament.

- Una carpeta “\**videoexposicio**” que contenigui el fitxer de video “.**mp4**” amb la exposició feta per l’alumne seguint el guió indicat.

- Un document `README.md` on s'especifiqui la informació i el funcionament de la aplicació web per fer proves, etc.

 RECURSOS

Apunts i documentació dels diferents mòduls

[Web de referència MySQL](https://dev.mysql.com/doc/refman/8.0/en/)

[Web de referència PHP](https://www.php.net/manual/es/index.php)

 ROL DE L’EQUIP DOCENT

Dinamització de l’activitat pas a pas.

Facilitador: Atendre els dubtes que tenen els alumnes quan fan l’activitat.

 AVALUACIÓ DE L’ACTIVITAT

**1. Producte** **i** **treball** **individual.**

Per avaluar l'activitat es tindrà en compte:

- El seguiment que el professorat faci de cada alumne durant el desenvolupament del producte (asistencia, dedicació, comportament professional, rols, etc...).

- L’aprenentatge i conèixement individual de l'alumne sobre el producte entregat.

- El rendiment de l’alumne a la validació individual.

- L’adeqüació i funcionament del producte als requeriments del client, amb especial èmphasi, entre d’altres elements a: 

  - Ús de GitHub adequat.

  - BBDD adequada al projecte.

  - Aspecte de l’aplicació homogeni i adequat al negoci proposat + CSS + Mockup.

  - Operacions amb BBDD mitjançant PDO

  - Validació d’informació i protecció a amenaces.

  - Visualització i gestió dels usuaris i recursos del Gaming Center

  - Estat dels recursos (Ocupat/Lliure/Reservat).

  - Històric d'ocupacions.

  - Filtratge simultani d’informació per múltiples camps.

  - Ús de variables de sessió.

**2. Video-exposició.**

A la video-exposició individual s'avaluarà la capacitat de l'alumne per justificar tècnicament el projecte i el seu domini de l'arquitectura del codi, més enllà de limitar-se a llegir el codi en pantalla, justificant per què s'han pres determinades decisions tècniques. **Sense una explicació adequada, independentment del producte lliurat, l'activitat no es considerarà resolta correctament.**

**3. Validació individual**

**Defensa del codi**: El funcionament de les noves funcionalitats de l'aplicació a la validació no garanteix per si sol la nota de la validació. El professor podrà formular preguntes aleatòries sobre el funcionament intern del codi realitzat.

**Criteri de penalització**: Qualsevol incapacitat per explicar el codi propi, així com explicacions incorrectes o dubtoses, penalitzarà severament la qualificació de la pràctica, independentment que el resultat visual o funcional sigui el demanat.
