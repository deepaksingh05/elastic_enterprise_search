import React from "react";

const Title =  (props) => {
  const result = props.result;
  return (
    <span className="sui-result__title"
      dangerouslySetInnerHTML={{ __html: result.title.raw }}
    />
  )
}
export default Title;