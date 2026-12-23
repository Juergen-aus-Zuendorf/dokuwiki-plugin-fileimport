window.fileimportSelectAll = function(value) {

    let boxes =
        document.querySelectorAll(
            'input[name="fileimport_entries[]"]'
        );


    boxes.forEach(function(box) {
        box.checked = value;
    });


    window.fileimportUpdateCount();
};



window.fileimportUpdateCount = function() {

    let boxes =
        document.querySelectorAll(
            'input[name="fileimport_entries[]"]'
        );


    let selected = 0;


    boxes.forEach(function(box) {

        if (box.checked) {
            selected++;
        }

    });


    let output =
        document.getElementById(
            'fileimport-count'
        );


    if (output) {

        output.innerHTML =
            'Ausgewählt: '
            + selected
            + ' von '
            + boxes.length
            + ' Dateien';

    }

};



document.addEventListener(
    'DOMContentLoaded',
    function() {

        let boxes =
            document.querySelectorAll(
                'input[name="fileimport_entries[]"]'
            );


        boxes.forEach(function(box) {

            box.addEventListener(
                'change',
                window.fileimportUpdateCount
            );

        });


        window.fileimportUpdateCount();

    }
);


function fileimportFilterByDate() {

    const input =
        document.getElementById('fileimport_date_filter');

    if (!input || !input.value) {
        return;
    }

    const parts = input.value.split('-');

    if (parts.length !== 3) {
        return;
    }

    /*
     * Beginn des eingegebenen Tages
     */
    const filterTimestamp =
        Math.floor(
            new Date(
                Number(parts[0]),
                Number(parts[1]) - 1,
                Number(parts[2]),
                0,
                0,
                0
            ).getTime() / 1000
        );


    const checkboxes =
        document.querySelectorAll(
            'input[name="fileimport_entries[]"]'
        );


    checkboxes.forEach(function (checkbox) {

        const timestamp =
            checkbox.getAttribute(
                'data-existing-timestamp'
            );

        /*
         * Neue Einträge besitzen keinen
         * vorhandenen Zeitstempel und
         * bleiben ausgewählt.
         */
        if (!timestamp) {
            return;
        }


        const existingTimestamp =
            Number(timestamp);


        if (Number.isNaN(existingTimestamp)) {
            return;
        }


        /*
         * Alles, was am Filterdatum oder
         * danach geändert wurde, abwählen.
         */
        checkbox.checked =
            existingTimestamp < filterTimestamp;
    });


    if (
        typeof fileimportUpdateCount ===
        'function'
    ) {
        fileimportUpdateCount();
    }
}


document.addEventListener('DOMContentLoaded', function () {

    const button =
        document.getElementById(
            'fileimport-date-filter-button'
        );

    if (button) {
        button.addEventListener(
            'click',
            fileimportFilterByDate
        );
    }

});
