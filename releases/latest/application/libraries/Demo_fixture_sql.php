<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Demo_fixture_sql {
    /** Convert MySQL 8-only fixture collations for MySQL 5.7/MariaDB hosts. */
    public static function compatible($sql) {
        return preg_replace('/\butf8mb4_0900_ai_ci\b/i','utf8mb4_unicode_ci',(string)$sql);
    }

    /** Parse dump statements without mistaking quoted instructions for SQL. */
    public static function statements($sql) {
        $sql=preg_replace('~/\*![0-9]{5}\s*(.*?)\*/~s','$1',$sql);
        $statements=array();$buffer='';$quote=null;$comment=null;$length=strlen($sql);
        for($i=0;$i<$length;$i++) {
            $c=$sql[$i];$next=$i+1<$length?$sql[$i+1]:'';
            if($comment==='line'){if($c==="\n"){$comment=null;$buffer.=' ';}continue;}
            if($comment==='block'){if($c==='*'&&$next==='/'){$comment=null;$i++;$buffer.=' ';}continue;}
            if($quote!==null){
                $buffer.=$c;
                if($c==='\\'&&$next!==''){$buffer.=$next;$i++;continue;}
                if($c===$quote){if($next===$quote){$buffer.=$next;$i++;}else $quote=null;}
                continue;
            }
            if($c==='"'||$c==="'"||$c==='`'){$quote=$c;$buffer.=$c;continue;}
            if($c==='#'||($c==='-'&&$next==='-'&&($i+2===$length||ctype_space($sql[$i+2])))){$comment='line';if($c==='-')$i++;continue;}
            if($c==='/'&&$next==='*'){$comment='block';$i++;continue;}
            if($c===';'){if(trim($buffer)!=='')$statements[]=trim($buffer);$buffer='';continue;}
            $buffer.=$c;
        }
        if($quote!==null||$comment==='block')throw new RuntimeException('Incomplete demo fixture SQL.');
        if(trim($buffer)!=='')$statements[]=trim($buffer);
        foreach($statements as $statement) {
            if(!preg_match('/^(?:CREATE\s+TABLE|INSERT\s+INTO|ALTER\s+TABLE|SET|LOCK\s+TABLES|UNLOCK\s+TABLES|DROP\s+TABLE)\b/i',$statement))throw new RuntimeException('Fixture contains an unsupported SQL statement.');
            // Filesystem access and privileged instructions never belong to a fixture.
            $tokens=preg_replace('/\x27(?:\\\\.|\x27\x27|[^\x27])*\x27|"(?:\\\\.|""|[^"])*"/s',"''",$statement);
            if(preg_match('/\b(?:OUTFILE|DUMPFILE|LOAD_FILE|DEFINER|TRIGGER|PROCEDURE|FUNCTION|GRANT)\b/i',$tokens))throw new RuntimeException('Fixture contains a privileged SQL directive.');
            if(preg_match('/^SET\s+(?:GLOBAL|PERSIST)\b/i',$tokens))throw new RuntimeException('Fixture cannot change server settings.');
        }
        return $statements;
    }
}
