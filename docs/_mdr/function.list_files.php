<?php

function List_Files($Files, $Recursive = true, $Sub = false, $Summaries = array())
{

    global $MDR;

    $Return = '<ul role="list">';

    foreach ($Files as $File => $Title) {
        if ($File === '__NON_RECURSIVE__') {
            $Return .= '<li>'.$Title.'</li>';
            continue;
        }

        $IsDirectory = is_array($Title);
        if ($IsDirectory) {
            require_once $MDR['Core'].'/function.url_to_title.php';
            $Href = $File;
            $LinkTitle = url_to_title($File);
        } else {
            $Href = $Sub.$File;
            $LinkTitle = $Title;
        }

        $Return .= '<li><a href="'.$Href.'">'.$LinkTitle.'</a>';
        if (isset($Summaries[$Href])) {
            $Return .= '<p>'.$Summaries[$Href].'</p>';
        }
        if ($IsDirectory && $Recursive) {
            $Return .= List_Files($Title, $Recursive, $File, $Summaries);
        }
        $Return .= '</li>';
    }

    $Return .= '</ul>';

    return $Return;
}
