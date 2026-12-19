/**
 * JavaScript functions for the admin pages of the Vereinsplan addon
 * for Liga Manager Online 4
 *
 * @package vereinsplan
 * @author  Dietmar Kersting
 * @version 1.4.0
 *
 * Changelog:
 *     19.12.2026  Rewritten without DHTML library (dhtml81.js no longer needed)
 */

/**
 * Sets the checked state of all checkboxes in the form of an element
 * and updates the continue button afterwards.
 *
 * @param {HTMLElement} elm   Element inside the form
 * @param {Function}    fn    Receives the checkbox and returns the new state
 */
function setAllCheckboxes(elm, fn) {
    for (const field of elm.form.elements) {
        if (field.type === 'checkbox') {
            field.checked = fn(field);
        }
    }
    cntChkActiv(elm);
}

/**
 * Checks all checkboxes in a form.
 *
 * @param {HTMLElement} elm   Element of the form that shall check all boxes
 */
function checkAll(elm) {
    setAllCheckboxes(elm, function () {
        return true;
    });
}

/**
 * Unchecks all checkboxes in a form.
 *
 * @param {HTMLElement} elm   Element of the form that shall uncheck all boxes
 */
function uncheckAll(elm) {
    setAllCheckboxes(elm, function () {
        return false;
    });
}

/**
 * Switches the state of all checkboxes in a form.
 *
 * @param {HTMLElement} elm   Element of the form that shall switch all boxes
 */
function switchAll(elm) {
    setAllCheckboxes(elm, function (field) {
        return !field.checked;
    });
}

/**
 * Removes the character ss (default: space) from both ends of a string.
 *
 * @param  {string} s    String to trim
 * @param  {string} ss   Character to remove
 * @return {string}
 */
function trim(s, ss = ' ') {
    let start = 0;
    let end = s.length;

    while (start < end && s.charAt(start) === ss) {
        start++;
    }
    while (end > start && s.charAt(end - 1) === ss) {
        end--;
    }
    return s.substring(start, end);
}

/**
 * Sets the text of the element with the given id (if it exists).
 *
 * @param {string} id     Id of the element
 * @param {string} text   New text
 */
function setText(id, text) {
    const element = document.getElementById(id);

    if (element) {
        element.textContent = text;
    }
}

/**
 * Sets the text color of the element with the given id (if it exists).
 *
 * @param {string} id      Id of the element
 * @param {string} color   Color
 */
function setColor(id, color) {
    const element = document.getElementById(id);

    if (element) {
        element.style.color = color;
    }
}

/**
 * Enables or disables a button and colors it accordingly.
 *
 * @param {HTMLInputElement} button   Button
 * @param {boolean}          enabled  true: enable, false: disable
 */
function setButton(button, enabled) {
    button.disabled = !enabled;
    button.style.color = enabled ? 'blue' : 'gray';
}

/**
 * Shows the names of the output files for a configuration name.
 *
 * @param {string} name   Name of the configuration (without extension)
 */
function showOutputFiles(name) {
    setText('vereinsplantxtoutfile1', name + '.txt');
    setText('vereinsplantxtoutfile2', name + '_res.txt');
    setText('vereinsplantxtpdffile', name + '.pdf.txt');
}

/**
 * Toggles style and access of the filename input box.
 *
 * @param {HTMLInputElement} elm    Option element (radio) of the form
 * @param {string}           wert   Value of the radio element: 1 = overwrite cfg file, 0 = new file
 */
function useCfg(elm, wert) {
    const form = elm.form;
    const content = trim(form.vereinsplandateiname.value);

    if (wert === '1') {
        // overwrite cfg file directly
        form.vereinsplandateiname.style.color = 'gray';
        form.vereinsplandateiname.disabled = true;
        setColor('vereinsplancfgnew', 'gray');
        setColor('vereinsplancfgnew2', 'gray');
        setColor('vereinsplantxtcreateplan', 'black');
        showOutputFiles(form.vereinsplancfg_auswahl.value);
        form.vereinsplanplan_erstellen.disabled = false;
        setButton(form.vereinsplanB1, true);
    } else {
        form.vereinsplandateiname.style.color = 'black';
        form.vereinsplandateiname.disabled = false;
        form.vereinsplanplan_erstellen.disabled = true;
        showOutputFiles(form.vereinsplandateiname.value);
        setColor('vereinsplantxtcreateplan', 'gray');
        if (content === '') {
            setColor('vereinsplancfgnew', 'red');
            setColor('vereinsplancfgnew2', 'red');
            setButton(form.vereinsplanB1, false);
        } else {
            setColor('vereinsplancfgnew', 'black');
            setColor('vereinsplancfgnew2', 'black');
        }
    }
}

/**
 * Checks some input values, e.g. the cfg filename, and toggles access to the continue button.
 *
 * @param  {HTMLInputElement} elm   Input element
 * @param  {string}           wert  Value of the element
 * @param  {string}           evt   0 = onkeyup, 1 = onblur
 * @return {boolean|undefined}      false if the input is invalid
 */
function chkinput(elm, wert, evt) {
    const name = elm.name;
    const lengthBefore = wert.length;

    wert = trim(wert);
    const changed = (lengthBefore !== wert.length);

    switch (name) {
        case 'vereinsplandateiname':
            if (wert === '') {
                setButton(elm.form.vereinsplanB1, false);
                setColor('vereinsplancfgnew', 'red');
                setColor('vereinsplancfgnew2', 'red');
                return false;
            }
            setColor('vereinsplancfgnew', 'black');
            setColor('vereinsplancfgnew2', 'black');
            if (evt === '1' && changed) {
                elm.form.vereinsplandateiname.value = wert;
            }
            setButton(elm.form.vereinsplanB1, true);
            showOutputFiles(wert);
            break;

        case 'vereinsplancfgAktiv_auswahl':
            setColor('vereinsplancfgAktivtxt', 'black');
            elm.form.vereinsplanE10.disabled = false;
            if (document.getElementById('vereinsplancfgAktiv_exists')) {
                document.getElementById('vereinsplancfgAktiv_exists').value = '1';
            }
            break;

        case 'vereinsplancfg_auswahl':
            setColor('vereinsplancfgLasttxt', 'black');
            elm.form.vereinsplanB0.disabled = false;
            if (document.getElementById('vereinsplancfg_exists')) {
                document.getElementById('vereinsplancfg_exists').value = '1';
            }
            break;

        default: {
            // the PDF logo fields with a longer name must be numbers
            const mustBeNumber = name.substring(0, 18) === 'vereinsplanpdflogo' && name.length > 19;

            if (wert === '' || (mustBeNumber && isNaN(wert))) {
                setColor(name + 'txt', 'red');
                return false;
            }
            setColor(name + 'txt', 'black');
            if (evt === '1' && changed) {
                elm.value = wert;
            }
            break;
        }
    }
}

/**
 * Removes spaces and slashes from both ends of the league path.
 *
 * @param {HTMLInputElement} elm    Input element
 * @param {string}           wert   Value of the element
 */
function trimpfad(elm, wert) {
    const path = trim(trim(trim(wert), '/'));

    if (path !== wert) {
        elm.form.vereinsplanligapfad.value = path;
    }
}

/**
 * At least one checked checkbox is needed to continue (on the league page at least
 * one team of every league). Changes the state of the continue button.
 *
 * @param {HTMLElement} elm   Changed checkbox element
 */
function cntChkActiv(elm) {
    const form = elm.form;
    const isLeaguePage = (form.name === 'vereinsplanB3');
    const button = form[form.name];
    const leagues = new Map();
    let checkedTotal = 0;

    if (!button) {
        return;
    }

    for (const field of form.elements) {
        if (field.type !== 'checkbox') {
            continue;
        }
        if (isLeaguePage) {
            const pos = field.value.indexOf('[');

            if (pos !== -1) {
                const league = field.value.substr(0, pos);

                if (!leagues.has(league)) {
                    leagues.set(league, 0);
                }
                if (field.checked) {
                    leagues.set(league, leagues.get(league) + 1);
                }
            }
        }
        if (field.checked) {
            checkedTotal++;
        }
    }

    let enabled = (checkedTotal > 0);

    if (enabled && isLeaguePage) {
        const leaguesWithTeams = [...leagues.values()].filter(function (count) {
            return count > 0;
        }).length;

        enabled = (leaguesWithTeams === leagues.size);
    }
    setButton(button, enabled);
}

/**
 * PDF orientation: portrait/landscape.
 * Saves the current values to hidden fields and toggles the image x/y position.
 *
 * @param {HTMLInputElement} elm    Changed checkbox element
 * @param {*}                wert   Not used
 */
function chgProps(elm, wert) {
    if (elm.name !== 'vereinsplanpdfformat') {
        return;
    }

    const form = elm.form;
    const fields = ['vereinsplanpdflogo1x', 'vereinsplanpdflogo1y', 'vereinsplanpdflogo2x', 'vereinsplanpdflogo2y'];

    // checked = landscape: save portrait values (h), load landscape values (q)
    // not checked = portrait: save landscape values (q), load portrait values (h)
    const saveSuffix = elm.checked ? 'h' : 'q';
    const loadSuffix = elm.checked ? 'q' : 'h';

    for (const field of fields) {
        form[field + saveSuffix].value = form[field].value;
        form[field].value = form[field + loadSuffix].value;
    }
}
