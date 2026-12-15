 Video-Exposició Projecte 2

**Requisits previs abans de prémer "Gravar"**

**Format i ubicació del lliurament:** El vídeo s'ha d'entregar en l'activitat del Moodle en format `.``mp4` i desar-lo també dins de la carpeta `\videoexposicio` del repositori privat de GitHub `CognomNom_DAW2_PJ2_Ampliem_GamingCenter`. 

**Dades de prova carregades:** La base de dades (desada a la ubicació  `\sql``\db_pj2_ampliem_gamingCenter.sql``)` s'ha d'omplir prèviament amb un joc de dades complet i variat (sales, mòduls, llocs de joc, usuaris amb diferents rols, reserves i històric d'ocupacions) que permetin veure adequadament les funcionalitats demanades posteriorment . 

**IMPORTANT:** No s'ha d'ensenyar primer tota l'aplicació funcionant i després tot el codi per separat. S'ha de seguir **estrictament** pas a pas el guió mostrat a continuació, **gravat** **en una única** **"toma"**, sense edicions posteriors i **anar MARCANT cada pas que es realitza**.

S'ha d'incorporar "en petit" la imatge de la càmara on s'ha de veure l'alumne explicant els punts a tractar SENSE INTERFERIR AMB EL CONTINGUT de la exposició. Pots moure aquesta "finestra" dinàmicament per evitar que tapi elements importants de la exposició. 

**RECORDA:** **Tota la gravació s'ha de fer en una única** **"toma", simulant una exposició presencial convencional.** ****

 GUIÓ DE LA VIDEOEXPOSICIÓ 

**Pas 0: L'estil de l'aplicació (disseny responsive)**

` [  ``]`	**1.** Fes un "tour" per tot el lloc web **en format mòbil** fent servir l'inspector del navegador, indicant els canvis respecte a la versió d'escriptori i justificant les decisions que t'han portat a fer aquesta implementació. Un cop finalitzat, torna a la versió "desktop" per la resta de la exposició.

**Bloc** **1: Arquitectura de la Base de Dades (Script SQL, Esquema Gràfic i Justificació)**

**En pantalla (Editor de codi i phpMyAdmin / Eina de modelatge):**

`[ ]`	**2.** Obre el fitxer `\sql\db_pj2_ampliem_gamingCenter.sql` i mostra l'**script SQL complet de creació de la base de dades**, assenyalant les claus primàries, les claus foranes, els tipus de dades i les restriccions aplicades si s'escau. 

`[ ]`	**3.** Tot seguit, **mostra** l'**esquema gràfic relacional** (amb el dissenyador de phpMyAdmin o MySQL Workbench) ben organitzat on s'observin amb claredat **totes les taules i les línies de relació** entre elles. 

`[ ]`	**4.** **Justificació de les taules:** **Explica** quina funció compleix cada taula del sistema i quines ampliacions has fet respecte a la base de dades de PJ1: 

    - Com s'emmagatzemen els **usuaris** i els seus **rols** (*administrador*, *gamemaster*, *gerent*, *personal manteniment*). 

    - Com s'estructura la jerarquia física del local (**sales**, **mòduls** i **llocs de joc** inventariats) i en quina taula/camp es desa la ruta de la **imatge de cada sala**. 

    - Quines taules gestionen les **reserves anticipades** (dia i franja horària) i l'**històric d'ocupacions** (data/hora d'inici i d'alliberament). 

`[ ]`	**5.** **Justificació de les relacions:** Explica la cardinalitat (1:N o N:M) de cada relació entre taules i per què és necessària per evitar redundància i garantir la integritat de les dades. Especialment, **explica i** **justifica** com has resolt a nivell relacional l'**assignació dinàmica de llocs de joc a un mòdul** en el moment d'una reserva o ocupació (tenint en compte que els recursos han d'estar inventariats i no es creen del no-res). 

**Bloc** **2: Control de Sessions, Rols i Protecció de Rutes**

`[ ]`	**6.** **Al navegador,** ****accedeix a la pàgina de **Login** e inicia sessió primer amb un usuari amb rol **Administrador**. Mostra el menú i les opcions d'administració que s'habiliten. 

`[ ]`	`7``.` ****Tanca la sessió (**Logout**) e inicia sessió amb un usuari **Gamemaster**. Demostra que les opcions d'administració no apareixen i comprova que, si escrius manualment la URL d'una pàgina d'administració a la barra del navegador, el sistema et denega l'accés o et redirigeix.

`[ ]`	**8.** **Torna al codi:** ****Obre els fitxers on gestiones l'autenticació i la verificació de permisos i assenyala on s'inicialitzen i es consulten les variables de sessió. **Explica** la condició que filtra l'accés segons el rol de l'usuari. 

**Bloc** **3: CRUD d'Usuaris / Personal del local (Rol Administrador)**

`[ ]`	**9.** **Al navegador**, i amb una sessió d'Administrador oberta, ves a la pàgina de Gestió d'Usuaris i intenta enviar el formulari d'alta d'usuari nou deixant camps buits o amb dades incorrectes per demostrar la **validació en client i l'alerta visual amb SweetAlert**. 

`[ ]`	**10.** **Torna al codi.** Mostra i **explica** la part de codi on has definit les validacions i el llançament del SweetAlert.   

`[ ]`	**11.** **De nou al navegador**, Mostra la creació d'un usuari nou assignant-li un rol (per exemple, *gamemaster* o *personal manteniment*).

`[ ]`	`1``2``.`A continuació, fes l'Intent de crear un usuari "duplicat". S'ha de veure que el sistema no ho permet.

`[ ]`	**13.** **Torna al codi**. Mostra i **explica** la part de codi on s'ha definit la creació d'un nou usuari, començant per les **validacions** **en servidor**, incloent la gestió de duplicats, el funcionament de les consultes preparades i el tractament segur de contrasenyes.

**Pas 4: CRUD de Recursos i Imatge de Sala (Rol Administrador)**

`[ ]`	`1``4``.`**Al navegador,** fes login com un **gamemaster** i mostra la imatge d'una sala. 

`[ ]`	`1``5``.`Localitza a la estructura d'arxius del projecte, l'arxiu amb la imatge de la sala del punt anterior. Mostra-la i copia el seu nom.

`[ ]`	`1``6``.`Localitza una imatge diferent en el teu disc dur, fora del projecte i canvia-li el nom per tal que coincideixi amb la imatge del punt anterior.

`[ ]`	`1``7``.`**Torna al navegador**, i amb una sessió d'**Administrador** oberta ves a la pàgina de **Gestió de Recursos** (*sales*, *mòduls* i *llocs de joc*) per editar la sala vista en el punt 14. 

 

`[ ]`	`1``8``.`Edita una sala diferent a la mostrada al punt 14 anterior. Has de **canviar** **la** **seva** **imatge** **per la que has preparat al punt 16** **anterior**. Desa els canvis.

`[ ]`	`19.`Surt de la sessió de l'Administrador i fes login de nou amb **gamemaster**. Comprova que la sala a la que has canviat la imatge al punt anterior mostra la imatge correcta i que la sala del punt 14 continua tenint la mateixa imatge que abans.

`[ ]`	`20``.`**Torna al codi**, localitza i **explica** el funcionament de tot el codi responsable del procediment del canvi d'imatge de la sala. 

`[ ]`	`21.`**Respon a la pregunta**. Com és possible que, si has posat el mateix nom a l'arxiu de la imatge de la sala editada que a la de l'altra sala, no mostrin la mateixa imatge totes dues sales? **Explica** on succeix la "màgia" al codi. 

`[ ]`	`22.`**Mostra al navegador** el correcte funcionament dels filtres sumatius. Pots escollir en quina implementació (usuaris o recursos) ho mostres.

`[ ]`	`23.`**Torna al codi**. Localitza i **explica** el funcionament dels filtres sumatius en la opció mostrada en el punt anterior.

`[ ]`	`2``4``.`**Mostra al navegador** el funcionament de les seguents opcions del CRUD de recursos:

1. Mostra les sales existents al sistema.

2. Crea una sala nova.

3. Mostra els mòduls existens al sistema.

4. Crea dos mòduls nous de diferents tipus i associa'ls a la nova sala.

5. Mostra els llocs de joc existents al sistema.

6. Crea els llocs de joc necessaris per omplir els mòduls creats al punt anterior.

`[ ]`	`2``5``.`Surt de la sessió d'administrador i entra com un gamemaster per mostrar la sala nova amb els nous mòduls i llocs de joc creats.

**Bloc** **5: Reserva Anticipada per Dia/Franja (Rol Gamemaster)**

`[ ]`	`2``6``.`**Continuant** **al navegador** **(amb sessió de Gamemaster).** Ves al panell principal de visualització del local i demostra com es distingeixen visualment els estats dels recursos: **Lliure, Ocupat i Reservat**. 

`[ ]`	`27.`**Mostra al codi** **i** **explica** com has fet que un mòdul es vegi diferent segons el seu estat (lliure, ocupat i reservat), i com es diferencia un estat "ocupat" i "reservat".

`[ ]`	`28.`**Torna al navegador** i intenta registrar quatre reserves d'un mòdul:

1. Per un dia anterior a l'actual.

2. Pel dia actual, però en una hora anterior a l'actual.

3. Per un dia i hora futures que ja estiguin reservades prèviament.

4. Per un dia i hora futures que estigui lliure.

`[ ]`	`2``9``.`**Mostra al codi** **i** **explica** com has fet que no deixi reservar un lloc de joc per una data i/o hora anterior a l'actual.

`[ ]`	`30.`**Mostra al codi** **i** **explica** com has fet que no deixi reservar un *lloc de joc* en una franja futura que ja estigui reservada prèviament. Es valorarà que es mostri que es comprova TOTA la franja, no només que coincideixi la data/hora d'inici, és a dir, si hi ha una reserva per un dia a les 16h fins les 18h, que es mostri que no es pugui fer una reserva de 17h a 19h.

**Pas 6: Adequació Dinàmica de Mòduls amb Inventari (Rol Gamemaster)**

`[ ]`	`31``.`**Mostra al navegador** on apareixen els *llocs de joc* que existeixen a l'inventari, amb quin mòdul estan assignats i ensenya els que es troben disponibles (no assignats a un altre mòdul ocupat o reservat en aquell moment). Localitza un que no estiqui assignat a un altre mòdul. Mostrar si hi ha un filtre sigui per facilitar aquesta localització de llocs de joc no assignats enlloc.

`[ ]`	`32``.`**Torna al navegador.**  ****Simula que **un grup de** **tres** **clients** **arriba al local** **per jugar al moment**, però nomes queda lliure un mòdul Dúo. Adequa el mòdul a la nova necessitat afegint el *lloc de joc* **sense assignar trobat en el punt anterior per encabir els tres clients.

`[ ]`	`33``.`**Explica** **pas a pas en el codi** la implementació d'aquesta funcionalitat anterior.

`[ ]`	`3``4``a``.`**Respòn a la pregunta.** Es controla els *llocs de joc* ocupats de cada mòdul i per tant es poden intercanviar *llocs de joc* entre mòduls que estiguin en ús però que no estiguin "plens"? o només es poden reubicar els *llocs de joc* que no estan associats a cap mòdul? **Si la resposta es "NO", pasa al punt 35 (Pas 7).**

`[ ]`	`3``4b``.`**Si** **la resposta a la anterior pregunta és que SI:**

Fes una demostració **al navegador** mostrant:

1. Intentar treure **dos** *llocs de joc* d'un **mòdul de tres** amb una ocupació de dos clients (i per tant només un lloc de joc buit). S'espera que el sistema no deixi treure'ls.

1. Treu el lloc buit per posar-lo en un altre mòdul qualsevol.

1. **Explica al** **codi** **pas a pas** com has programat aquest comportament.

**Pas 7:** **Històric d'ús de mòduls**

`[ ]`	`35.`**Al navegador.** **Mostra** de forma exhaustiva l'apartat d'històric amb les funcionalitats que hagis incorporat , p.e: camps que es mostren, filtres, paginació, etc...

`[ ]`	`36.`**Explica** **al codi** **pas a pas** quina sol·lució lògica has escollit per  implementar què passa amb un element d'historial associat a un **gameMaster** quan esborrem a aquest usuari. S'esborra el registre de l'historial? Es canvia de gameMaster que la gestiona? Què passa si encara si el mòdul està reservat o en ús? 

`[ ]`	`37.`**Al navegador**, fes una prova real completa d'esborrar un usuari **gameMaster** que tingui varis elements a l'historial (tancat, reservat i/o en curs) associats per confirmar que la lògica explicada al punt anterior funciona. **Mostra a més a més del funcionament, com es canvien els registres a la base de dades (abans i desprès)**.

**Pas 8: El personal de manteniment (Gestió de llocs de joc fora de producció)**

`[ ]`	`38.`**Al navegador**, tanca la sessió actual i inicia sessió amb un usuari amb rol **Personal de manteniment**. Mostra les vistes o opcions específiques que té habilitades aquest perfil i comprova que no pot accedir a les funcionalitats exclusives de *Gamemaster* o *Administrador*.

`[ ]`	`39.`Ves a l'apartat de gestió dels *llocs de joc*, localitza un **lloc de joc operatiu** que formi part d'un mòdul actiu i marca'l com a **espatllat / fora de producció** (mostrant la confirmació amb *SweetAlert* si hi és implementada).

`[ ]`	`40.` Comprova al navegador (iniciant sessió com a ***Gamemaster***, o des de la vista de recursos) que:

  - El mòdul al qual pertanyia aquest *lloc de joc* ara mostra **un lloc menys disponible** (s'ha reduït la seva capacitat efectiva).

  - Quan un *Gamemaster* intenta afegir dinàmicament un lloc de joc a un mòdul des de l'inventari, **aquest recurs espatllat no apareix com a disponible**.

`[ ]`	`4``1``.` **Torna al codi**. Localitza i **explica** **el codi** amb la lògica que canvia l'estat del lloc de joc a *fora de producció*, explicant com es desvincula i queda bloquejat perquè no pugui ser assignat a cap mòdul ni ocupació fins que el personal de manteniment el repari.

**[**  **] 42.De nou al navegador**, Entra de nou com a **Personal de manteniment**, marca el lloc de joc anterior com a **reparat / operatiu** i demostra tot seguit (com a *Gamemaster*) que el recurs torna a aparèixer a l'inventari lliure i es pot assignar a **qualsevol mòdul** que ho necessiti.

**[**  **] 43.Respon a la pregunta i justifica-ho al codi**: **Què passaria** **si el personal de manteniment intenta marcar com a espatllat un lloc de joc que en aquell mateix moment està ocupat per un client o té una reserva futura confirmada?** Mostra en el codi (o amb una prova en viu) com has gestionat aquesta casuística per evitar inconsistències a la base de dades.

 Lliurament

Es pujarà el codi a un repositori **privat** de GitHub col·laboratiu compartit amb el professor. El nom del repositori seguirà l'estructura de nom:

`CognomNom_DAW2_PJ2``_Ampliem``_GamingCenter`. 

A l'arrel del repositori cal incloure:

- Una carpeta “**\sql**” que contengui el fitxer SQL amb la base de dades (`db_pj2_ampliem_gamingCenter.sql`). HA D’INCLOURE TOTES LES DADES DE PROVA QUE HEU INTRODUIT PER COMPROVAR EL FUNCIONAMENT. Es valorarà negativament una activitat sense dades de sales i reserves variades per fer les proves de funcionament.

- Una carpeta “\**videoexposicio**” que contenigui el fitxer de video “.**mp4**” amb la exposició feta per l’alumne seguint el guió indicat.

- Un document `README.md` on s'especifiqui la informació i el funcionament de la aplicació web per fer proves, etc.

 AVALUACIÓ DE L’ACTIVITAT

A la video-exposició individual s'avaluarà la capacitat de l'alumne per justificar tècnicament el projecte i el seu domini de l'arquitectura del codi, més enllà de limitar-se a llegir el codi en pantalla, justificant per què s'han pres determinades decisions tècniques. **Sense una explicació adequada, independentment del producte lliurat, l'activitat no es considerarà resolta correctament.**


